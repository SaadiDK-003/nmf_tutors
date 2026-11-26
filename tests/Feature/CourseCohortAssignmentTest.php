<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CourseCohortAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_same_subject_courses_for_different_teachers(): void
    {
        $admin = User::factory()->admin()->create();
        $amina = User::factory()->teacher()->create(['name' => 'Amina Teacher']);
        $sarah = User::factory()->teacher()->create(['name' => 'Sarah Teacher']);

        $omar = User::factory()->student()->create(['name' => 'Omar Student']);
        $junaid = User::factory()->student()->create(['name' => 'Junaid Student']);
        $jamal = User::factory()->student()->create(['name' => 'Jamal Student']);
        $sana = User::factory()->student()->create(['name' => 'Sana Student']);

        $this->actingAs($admin)
            ->post('/admin/courses', $this->courseTimetablePayload([
                'title' => 'English',
                'description' => 'Amina cohort',
                'teacher_id' => $amina->id,
                'student_ids' => [$omar->id, $junaid->id],
                'meet_link' => 'https://meet.google.com/amina-english',
            ]))
            ->assertRedirect('/admin/courses');

        $this->actingAs($admin)
            ->post('/admin/courses', $this->courseTimetablePayload([
                'title' => 'English',
                'description' => 'Sarah cohort',
                'teacher_id' => $sarah->id,
                'student_ids' => [$jamal->id, $sana->id],
                'meet_link' => 'https://meet.google.com/sarah-english',
            ]))
            ->assertRedirect('/admin/courses');

        $englishCourses = Course::query()
            ->where('title', 'English')
            ->with('students:id')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $englishCourses);

        $aminaCourse = $englishCourses->firstWhere('teacher_id', $amina->id);
        $sarahCourse = $englishCourses->firstWhere('teacher_id', $sarah->id);

        $this->assertNotNull($aminaCourse);
        $this->assertNotNull($sarahCourse);
        $this->assertEqualsCanonicalizing([$omar->id, $junaid->id], $aminaCourse->students->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$jamal->id, $sana->id], $sarahCourse->students->pluck('id')->all());

        $this->actingAs($admin)
            ->get('/admin/courses')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Courses', false)
                ->has('courses', 2)
                ->where('courses.0.title', 'English')
                ->where('courses.1.title', 'English')
                ->where('studentSubjectTitles.'.(string) $omar->id, ['English']));
    }

    public function test_same_teacher_cannot_have_two_courses_with_same_title(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post('/admin/courses', $this->courseTimetablePayload([
                'title' => 'English',
                'teacher_id' => $teacher->id,
                'student_ids' => [$student->id],
            ]))
            ->assertRedirect('/admin/courses');

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->post('/admin/courses', $this->courseTimetablePayload([
                'title' => 'english',
                'teacher_id' => $teacher->id,
                'student_ids' => [],
            ]))
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors('title');

        $this->assertSame(1, Course::query()->where('teacher_id', $teacher->id)->count());
    }

    public function test_student_cannot_join_second_course_with_same_title_but_can_join_other_subject(): void
    {
        $admin = User::factory()->admin()->create();
        $amina = User::factory()->teacher()->create();
        $sarah = User::factory()->teacher()->create();
        $omar = User::factory()->student()->create(['name' => 'Omar Student']);

        $this->actingAs($admin)
            ->post('/admin/courses', $this->courseTimetablePayload([
                'title' => 'English',
                'teacher_id' => $amina->id,
                'student_ids' => [$omar->id],
                'meet_link' => 'https://meet.google.com/amina-eng',
            ]))
            ->assertRedirect('/admin/courses');

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->post('/admin/courses', $this->courseTimetablePayload([
                'title' => 'English',
                'teacher_id' => $sarah->id,
                'student_ids' => [$omar->id],
                'meet_link' => 'https://meet.google.com/sarah-eng',
            ]))
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors('student_ids');

        // Different subject is allowed, but weekly times must not overlap Omar's English slot.
        $this->actingAs($admin)
            ->post('/admin/courses', $this->courseTimetablePayload([
                'title' => 'Mathematics',
                'teacher_id' => $sarah->id,
                'student_ids' => [$omar->id],
                'meet_link' => 'https://meet.google.com/sarah-math',
                'start_time' => '19:00',
                'end_time' => '20:00',
            ]))
            ->assertRedirect('/admin/courses');

        $this->assertTrue(
            Course::query()
                ->where('title', 'Mathematics')
                ->where('teacher_id', $sarah->id)
                ->whereHas('students', fn ($query) => $query->whereKey($omar->id))
                ->exists(),
        );
    }

    public function test_admin_can_delete_course(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'English',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->delete('/admin/courses/'.$course->id)
            ->assertRedirect('/admin/courses');

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }
}
