<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StudentWeeklyScheduleConflictTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_create_course_with_student_overlapping_weekly_slot(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $omar = User::factory()->student()->create(['name' => 'Omar Student']);

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['wed'],
                'start_time' => '20:15',
                'end_time' => '21:00',
                'meet_link' => 'https://meet.google.com/html-basics',
            ]), [
                'title' => 'HTML Basics',
                'description' => null,
                'teacher_id' => $teacher->id,
                'student_ids' => [$omar->id],
            ]))
            ->assertRedirect('/admin/courses');

        $this->assertDatabaseHas('courses', ['title' => 'HTML Basics']);

        $otherTeacher = User::factory()->teacher()->create();

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['mon', 'wed', 'fri'],
                'start_time' => '20:15',
                'end_time' => '21:00',
                'meet_link' => 'https://meet.google.com/website-dev',
            ]), [
                'title' => 'Website Development',
                'description' => null,
                'teacher_id' => $otherTeacher->id,
                'student_ids' => [$omar->id],
            ]))
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors(['time_slots', 'student_ids']);

        $this->assertDatabaseMissing('courses', ['title' => 'Website Development']);
    }

    public function test_can_create_course_with_same_days_but_non_overlapping_times(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $omar = User::factory()->student()->create(['name' => 'Omar Student']);

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['wed'],
                'start_time' => '20:15',
                'end_time' => '21:00',
                'meet_link' => 'https://meet.google.com/html-basics',
            ]), [
                'title' => 'HTML Basics',
                'description' => null,
                'teacher_id' => $teacher->id,
                'student_ids' => [$omar->id],
            ]))
            ->assertRedirect('/admin/courses');

        $otherTeacher = User::factory()->teacher()->create();

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['mon', 'wed', 'fri'],
                'start_time' => '16:00',
                'end_time' => '18:00',
                'meet_link' => 'https://meet.google.com/website-dev',
            ]), [
                'title' => 'Website Development',
                'description' => null,
                'teacher_id' => $otherTeacher->id,
                'student_ids' => [$omar->id],
            ]))
            ->assertRedirect('/admin/courses')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('courses', ['title' => 'Website Development']);
    }

    public function test_cannot_enroll_student_into_course_with_conflicting_timetable(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();
        $omar = User::factory()->student()->create(['name' => 'Omar Student']);

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['wed'],
                'start_time' => '20:15',
                'end_time' => '21:00',
                'meet_link' => 'https://meet.google.com/html-basics',
            ]), [
                'title' => 'HTML Basics',
                'description' => null,
                'teacher_id' => $teacherA->id,
                'student_ids' => [$omar->id],
            ]))
            ->assertRedirect('/admin/courses');

        $website = Course::query()->create([
            'title' => 'Website Development',
            'teacher_id' => $teacherB->id,
        ]);

        $this->actingAs($admin)
            ->put("/admin/courses/{$website->id}/weekly-schedule", $this->courseTimetablePayload([
                'days_of_week' => ['mon', 'wed', 'fri'],
                'start_time' => '20:15',
                'end_time' => '21:00',
                'meet_link' => 'https://meet.google.com/website-dev',
            ]))
            ->assertRedirect(route('admin.courses.index'));

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->put("/admin/courses/{$website->id}", [
                'title' => 'Website Development',
                'description' => null,
                'teacher_id' => $teacherB->id,
                'student_ids' => [$omar->id],
            ])
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors('student_ids');

        $this->assertFalse($website->fresh()->students()->whereKey($omar->id)->exists());
    }

    public function test_cannot_upsert_timetable_that_conflicts_for_enrolled_student(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();
        $omar = User::factory()->student()->create(['name' => 'Omar Student']);

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['wed'],
                'start_time' => '20:15',
                'end_time' => '21:00',
                'meet_link' => 'https://meet.google.com/html-basics',
            ]), [
                'title' => 'HTML Basics',
                'description' => null,
                'teacher_id' => $teacherA->id,
                'student_ids' => [$omar->id],
            ]))
            ->assertRedirect('/admin/courses');

        $website = Course::query()->create([
            'title' => 'Website Development',
            'teacher_id' => $teacherB->id,
        ]);
        $website->students()->sync([$omar->id]);

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->put("/admin/courses/{$website->id}/weekly-schedule", $this->courseTimetablePayload([
                'days_of_week' => ['mon', 'wed', 'fri'],
                'start_time' => '20:15',
                'end_time' => '21:00',
                'meet_link' => 'https://meet.google.com/website-dev',
            ]))
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors('time_slots');

        $this->assertNull($website->fresh()->weeklySchedule);
    }
}
