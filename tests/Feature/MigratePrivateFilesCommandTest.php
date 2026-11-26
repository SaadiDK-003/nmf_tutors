<?php

namespace Tests\Feature;

use App\Enums\CustomFieldType;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\LearningResource;
use App\Models\User;
use App\Support\PrivateFileStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MigratePrivateFilesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_does_not_move_files_and_real_run_migrates_leaving_branding(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create([
            'cv_path' => 'teachers/cvs/legacy-cv.pdf',
            'profile_photo_path' => 'teachers/photos/legacy-photo.jpg',
        ]);
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Migrate Course',
            'teacher_id' => $teacher->id,
        ]);

        Storage::disk('public')->put('teachers/cvs/legacy-cv.pdf', 'cv-bytes');
        Storage::disk('public')->put('teachers/photos/legacy-photo.jpg', 'photo-bytes');
        Storage::disk('public')->put('assignments/legacy-brief.pdf', 'assignment-bytes');
        Storage::disk('public')->put('assignment-submissions/legacy-work.pdf', 'submission-bytes');
        Storage::disk('public')->put('learning-resources/legacy-notes.pdf', 'resource-bytes');
        Storage::disk('public')->put('custom-fields/'.$teacher->id.'/legacy-field.pdf', 'field-bytes');
        Storage::disk('public')->put('branding/logo.png', 'branding-bytes');

        $assignment = Assignment::query()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'title' => 'Legacy homework',
            'instructions' => 'Read me',
            'status' => 'published',
            'due_at' => now()->addDay(),
            'attachment_path' => 'assignments/legacy-brief.pdf',
            'original_filename' => 'legacy-brief.pdf',
        ]);

        AssignmentSubmission::query()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'file_path' => 'assignment-submissions/legacy-work.pdf',
            'original_filename' => 'legacy-work.pdf',
            'submitted_at' => now(),
            'status' => 'submitted',
        ]);

        LearningResource::query()->create([
            'uploaded_by' => $teacher->id,
            'course_id' => $course->id,
            'title' => 'Legacy notes',
            'type' => 'notes',
            'file_path' => 'learning-resources/legacy-notes.pdf',
            'original_filename' => 'legacy-notes.pdf',
            'visibility' => 'all_students',
            'is_published' => true,
        ]);

        $field = CustomField::query()->create([
            'name' => 'legacy_doc',
            'label' => 'Legacy Doc',
            'type' => CustomFieldType::File,
            'is_required' => false,
            'is_active' => true,
            'sort_order' => 1,
            'applies_to' => 'teacher',
        ]);

        CustomFieldValue::query()->create([
            'custom_field_id' => $field->id,
            'model_type' => User::class,
            'model_id' => $teacher->id,
            'value' => 'custom-fields/'.$teacher->id.'/legacy-field.pdf',
        ]);

        $this->artisan('nmf:migrate-private-files', ['--dry-run' => true])
            ->assertSuccessful();

        Storage::disk('public')->assertExists('teachers/cvs/legacy-cv.pdf');
        Storage::disk('local')->assertMissing('teachers/cvs/legacy-cv.pdf');
        Storage::disk('public')->assertExists('branding/logo.png');

        $this->artisan('nmf:migrate-private-files')
            ->assertSuccessful();

        foreach ([
            'teachers/cvs/legacy-cv.pdf',
            'teachers/photos/legacy-photo.jpg',
            'assignments/legacy-brief.pdf',
            'assignment-submissions/legacy-work.pdf',
            'learning-resources/legacy-notes.pdf',
            'custom-fields/'.$teacher->id.'/legacy-field.pdf',
        ] as $path) {
            Storage::disk('local')->assertExists($path);
            Storage::disk('public')->assertMissing($path);
            $this->assertSame('local', PrivateFileStorage::diskFor($path));
        }

        Storage::disk('public')->assertExists('branding/logo.png');
        Storage::disk('local')->assertMissing('branding/logo.png');

        $this->actingAs($teacher)
            ->get(route('assignments.attachment.download', $assignment))
            ->assertOk();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.users.cv', $teacher))
            ->assertOk();

        $outsider = User::factory()->teacher()->create();
        $this->actingAs($outsider)
            ->get(route('assignments.attachment.download', $assignment))
            ->assertForbidden();
    }
}
