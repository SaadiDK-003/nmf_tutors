<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LearningResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LearningResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_resource_and_student_can_see_it(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Tajweed Lab',
            'teacher_id' => $teacher->id,
            'description' => 'Practice course',
        ]);
        $course->students()->attach($student->id);

        $file = UploadedFile::fake()->create('worksheet.pdf', 120, 'application/pdf');

        $this->actingAs($admin)
            ->post('/admin/resources', [
                'title' => 'Week 1 worksheet',
                'type' => 'worksheet',
                'description' => 'Practice sheet',
                'course_id' => $course->id,
                'visibility' => 'course',
                'is_published' => '1',
                'file' => $file,
            ])
            ->assertRedirect('/admin/resources');

        $this->assertDatabaseHas('learning_resources', [
            'title' => 'Week 1 worksheet',
            'visibility' => 'course',
            'subject' => null,
        ]);

        $this->actingAs($admin)
            ->get('/admin/resources')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Resources', false)
                ->has('resources', 1)
                ->where('resources.0.title', 'Week 1 worksheet')
                ->where('resources.0.uploader.name', $admin->name));

        $this->actingAs($student)
            ->get('/resources')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Resources/Index', false)
                ->has('resources', 1)
                ->where('resources.0.title', 'Week 1 worksheet')
                ->where('resources.0.type_label', 'Worksheet'));

        $resource = LearningResource::query()->firstOrFail();

        $this->actingAs($student)
            ->get('/resources/'.$resource->id.'/download')
            ->assertOk();
    }

    public function test_upload_requires_a_course(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $file = UploadedFile::fake()->create('notes.pdf', 80, 'application/pdf');

        $this->actingAs($admin)
            ->post('/admin/resources', [
                'title' => 'Missing course',
                'type' => 'notes',
                'visibility' => 'course',
                'is_published' => '1',
                'file' => $file,
            ])
            ->assertSessionHasErrors(['course_id']);
    }

    public function test_new_uploads_reject_all_students_visibility(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Portal Course',
            'teacher_id' => $teacher->id,
        ]);
        $file = UploadedFile::fake()->create('notes.pdf', 80, 'application/pdf');

        $this->actingAs($admin)
            ->post('/admin/resources', [
                'title' => 'Portal wide',
                'type' => 'notes',
                'course_id' => $course->id,
                'visibility' => 'all_students',
                'is_published' => '1',
                'file' => $file,
            ])
            ->assertSessionHasErrors(['visibility']);
    }

    public function test_teachers_only_resource_with_course_is_hidden_from_students(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Staff Notes Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $file = UploadedFile::fake()->create('staff.pdf', 80, 'application/pdf');

        $this->actingAs($teacher)
            ->post('/teacher/resources', [
                'title' => 'Staff only pack',
                'type' => 'reference',
                'course_id' => $course->id,
                'visibility' => 'teachers',
                'is_published' => '1',
                'file' => $file,
            ])
            ->assertRedirect('/teacher/resources');

        $this->actingAs($student)
            ->get('/resources')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('resources', 0));
    }

    public function test_student_cannot_see_teachers_only_resource(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        LearningResource::factory()->create([
            'uploaded_by' => $admin->id,
            'visibility' => 'teachers',
            'is_published' => true,
            'file_path' => 'learning-resources/secret.pdf',
        ]);

        Storage::disk('public')->put('learning-resources/secret.pdf', 'secret');

        $this->actingAs($student)
            ->get('/resources')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('resources', 0));
    }

    public function test_non_enrolled_student_cannot_see_or_download_course_resource(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create();
        $enrolled = User::factory()->student()->create();
        $outsider = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Arabic Foundations',
            'teacher_id' => $teacher->id,
            'description' => 'Course',
        ]);
        $course->students()->attach($enrolled->id);

        $resource = LearningResource::factory()->create([
            'uploaded_by' => $teacher->id,
            'course_id' => $course->id,
            'visibility' => 'course',
            'is_published' => true,
            'file_path' => 'learning-resources/course.pdf',
            'original_filename' => 'course.pdf',
        ]);

        Storage::disk('public')->put('learning-resources/course.pdf', 'course-file');

        $this->actingAs($outsider)
            ->get('/resources')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('resources', 0));

        $this->actingAs($outsider)
            ->get('/resources/'.$resource->id.'/download')
            ->assertForbidden();

        $this->actingAs($enrolled)
            ->get('/resources')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('resources', 1)
                ->where('resources.0.id', $resource->id));
    }

    public function test_uploader_can_download_via_gated_route(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create();
        $resource = LearningResource::factory()->create([
            'uploaded_by' => $teacher->id,
            'visibility' => 'teachers',
            'is_published' => true,
            'file_path' => 'learning-resources/teacher.pdf',
            'original_filename' => 'teacher.pdf',
        ]);

        Storage::disk('public')->put('learning-resources/teacher.pdf', 'teacher-file');

        $this->actingAs($teacher)
            ->get('/resources/'.$resource->id.'/download')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=teacher.pdf');
    }

    public function test_teachers_only_see_their_own_resources_admin_sees_all(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $teacherA = User::factory()->teacher()->create(['name' => 'Teacher A']);
        $teacherB = User::factory()->teacher()->create(['name' => 'Teacher B']);
        $student = User::factory()->student()->create();

        $course = Course::query()->create([
            'title' => 'Shared Subject Course',
            'teacher_id' => $teacherA->id,
        ]);
        $course->students()->attach($student->id);

        $onlyMe = LearningResource::factory()->create([
            'uploaded_by' => $teacherA->id,
            'course_id' => $course->id,
            'title' => 'Private pack',
            'visibility' => 'teachers',
            'is_published' => true,
            'file_path' => 'learning-resources/private.pdf',
            'original_filename' => 'private.pdf',
        ]);

        $courseResource = LearningResource::factory()->create([
            'uploaded_by' => $teacherA->id,
            'course_id' => $course->id,
            'title' => 'Course worksheet',
            'visibility' => 'course',
            'is_published' => true,
            'file_path' => 'learning-resources/course-ws.pdf',
            'original_filename' => 'course-ws.pdf',
        ]);

        Storage::disk('public')->put('learning-resources/private.pdf', 'private');
        Storage::disk('public')->put('learning-resources/course-ws.pdf', 'course');

        $this->actingAs($teacherA)
            ->get('/teacher/resources')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Resources', false)
                ->has('resources', 2)
                ->where('visibilities.1.label', 'Only me')
                ->where('resources.0.visibility_label', fn (string $label) => in_array($label, ['Only me', 'Students in this course'], true)));

        $this->actingAs($teacherB)
            ->get('/teacher/resources')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Resources', false)
                ->has('resources', 0)
                ->where('visibilities.1.label', 'Only me'));

        $this->actingAs($admin)
            ->get('/admin/resources')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Resources', false)
                ->has('resources', 2)
                ->where('visibilities.1.label', 'Only me'));

        $this->actingAs($student)
            ->get('/resources')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('resources', 1)
                ->where('resources.0.id', $courseResource->id));

        $this->actingAs($teacherB)
            ->get('/resources/'.$onlyMe->id.'/download')
            ->assertForbidden();

        $this->actingAs($teacherB)
            ->get('/resources/'.$courseResource->id.'/download')
            ->assertForbidden();

        $this->actingAs($teacherA)
            ->get('/resources/'.$onlyMe->id.'/download')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/resources/'.$courseResource->id.'/download')
            ->assertOk();
    }

    public function test_teacher_cannot_attach_another_teachers_course(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create();
        $other = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Other course',
            'teacher_id' => $other->id,
            'description' => 'Not theirs',
        ]);

        $file = UploadedFile::fake()->create('notes.pdf', 80, 'application/pdf');

        $this->actingAs($teacher)
            ->post('/teacher/resources', [
                'title' => 'Wrong course',
                'type' => 'notes',
                'course_id' => $course->id,
                'visibility' => 'course',
                'is_published' => '1',
                'file' => $file,
            ])
            ->assertSessionHasErrors(['course_id']);
    }
}
