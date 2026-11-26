<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TeacherWeeklyScheduleConflictTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_create_course_with_teacher_overlapping_weekly_slot(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Saad Ahmad']);
        $studentA = User::factory()->student()->create();
        $studentB = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['wed'],
                'start_time' => '19:15',
                'end_time' => '20:00',
                'meet_link' => 'https://meet.google.com/html-basics',
            ]), [
                'title' => 'HTML Basics',
                'description' => null,
                'teacher_id' => $teacher->id,
                'student_ids' => [$studentA->id],
            ]))
            ->assertRedirect('/admin/courses');

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['wed'],
                'start_time' => '19:15',
                'end_time' => '20:00',
                'meet_link' => 'https://meet.google.com/website-dev',
            ]), [
                'title' => 'Website Development',
                'description' => null,
                'teacher_id' => $teacher->id,
                'student_ids' => [$studentB->id],
            ]))
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors(['time_slots', 'teacher_id']);

        $this->assertDatabaseMissing('courses', ['title' => 'Website Development']);
    }

    public function test_can_create_course_with_same_teacher_non_overlapping_times(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Saad Ahmad']);
        $studentA = User::factory()->student()->create();
        $studentB = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['wed'],
                'start_time' => '19:15',
                'end_time' => '20:00',
                'meet_link' => 'https://meet.google.com/html-basics',
            ]), [
                'title' => 'HTML Basics',
                'description' => null,
                'teacher_id' => $teacher->id,
                'student_ids' => [$studentA->id],
            ]))
            ->assertRedirect('/admin/courses');

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['wed'],
                'start_time' => '16:00',
                'end_time' => '18:00',
                'meet_link' => 'https://meet.google.com/website-dev',
            ]), [
                'title' => 'Website Development',
                'description' => null,
                'teacher_id' => $teacher->id,
                'student_ids' => [$studentB->id],
            ]))
            ->assertRedirect('/admin/courses')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('courses', ['title' => 'Website Development']);
    }

    public function test_cannot_upsert_timetable_that_conflicts_for_teacher(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Saad Ahmad']);
        $studentA = User::factory()->student()->create();
        $studentB = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['wed'],
                'start_time' => '19:15',
                'end_time' => '20:00',
                'meet_link' => 'https://meet.google.com/html-basics',
            ]), [
                'title' => 'HTML Basics',
                'description' => null,
                'teacher_id' => $teacher->id,
                'student_ids' => [$studentA->id],
            ]))
            ->assertRedirect('/admin/courses');

        $website = Course::query()->create([
            'title' => 'Website Development',
            'teacher_id' => $teacher->id,
        ]);
        $website->students()->sync([$studentB->id]);

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->put("/admin/courses/{$website->id}/weekly-schedule", $this->courseTimetablePayload([
                'days_of_week' => ['wed'],
                'start_time' => '19:15',
                'end_time' => '20:00',
                'meet_link' => 'https://meet.google.com/website-dev',
            ]))
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors('time_slots');

        $this->assertNull($website->fresh()->weeklySchedule);
    }

    public function test_cannot_reassign_teacher_onto_conflicting_timetable(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $teacherA = User::factory()->teacher()->create(['name' => 'Saad Ahmad']);
        $teacherB = User::factory()->teacher()->create(['name' => 'Amina Teacher']);
        $studentA = User::factory()->student()->create();
        $studentB = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['wed'],
                'start_time' => '19:15',
                'end_time' => '20:00',
                'meet_link' => 'https://meet.google.com/html-basics',
            ]), [
                'title' => 'HTML Basics',
                'description' => null,
                'teacher_id' => $teacherA->id,
                'student_ids' => [$studentA->id],
            ]))
            ->assertRedirect('/admin/courses');

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['wed'],
                'start_time' => '19:15',
                'end_time' => '20:00',
                'meet_link' => 'https://meet.google.com/website-dev',
            ]), [
                'title' => 'Website Development',
                'description' => null,
                'teacher_id' => $teacherB->id,
                'student_ids' => [$studentB->id],
            ]))
            ->assertRedirect('/admin/courses');

        $website = Course::query()->where('title', 'Website Development')->firstOrFail();

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->put("/admin/courses/{$website->id}", [
                'title' => 'Website Development',
                'description' => null,
                'teacher_id' => $teacherA->id,
                'student_ids' => [$studentB->id],
            ])
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors('teacher_id');

        $this->assertSame($teacherB->id, $website->fresh()->teacher_id);
    }

    public function test_overnight_slot_conflicts_with_next_morning_slot_for_same_teacher(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Saad Ahmad']);
        $studentA = User::factory()->student()->create();
        $studentB = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['mon'],
                'start_time' => '23:00',
                'end_time' => '00:30',
                'time_slots' => [
                    ['day' => 'mon', 'start' => '23:00', 'end' => '00:30'],
                ],
                'meet_link' => 'https://meet.google.com/overnight',
            ]), [
                'title' => 'Late Class',
                'description' => null,
                'teacher_id' => $teacher->id,
                'student_ids' => [$studentA->id],
            ]))
            ->assertRedirect('/admin/courses')
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['tue'],
                'start_time' => '00:00',
                'end_time' => '01:00',
                'time_slots' => [
                    ['day' => 'tue', 'start' => '00:00', 'end' => '01:00'],
                ],
                'meet_link' => 'https://meet.google.com/early-tue',
            ]), [
                'title' => 'Early Tuesday',
                'description' => null,
                'teacher_id' => $teacher->id,
                'student_ids' => [$studentB->id],
            ]))
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors(['time_slots', 'teacher_id']);

        $this->assertDatabaseMissing('courses', ['title' => 'Early Tuesday']);
    }

    public function test_overnight_slot_does_not_conflict_with_next_afternoon_for_same_teacher(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Saad Ahmad']);
        $studentA = User::factory()->student()->create();
        $studentB = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['mon'],
                'start_time' => '23:00',
                'end_time' => '00:30',
                'time_slots' => [
                    ['day' => 'mon', 'start' => '23:00', 'end' => '00:30'],
                ],
                'meet_link' => 'https://meet.google.com/overnight',
            ]), [
                'title' => 'Late Class',
                'description' => null,
                'teacher_id' => $teacher->id,
                'student_ids' => [$studentA->id],
            ]))
            ->assertRedirect('/admin/courses')
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post('/admin/courses', array_merge($this->courseTimetablePayload([
                'days_of_week' => ['tue'],
                'start_time' => '16:00',
                'end_time' => '18:00',
                'time_slots' => [
                    ['day' => 'tue', 'start' => '16:00', 'end' => '18:00'],
                ],
                'meet_link' => 'https://meet.google.com/tue-afternoon',
            ]), [
                'title' => 'Tuesday Afternoon',
                'description' => null,
                'teacher_id' => $teacher->id,
                'student_ids' => [$studentB->id],
            ]))
            ->assertRedirect('/admin/courses')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('courses', ['title' => 'Tuesday Afternoon']);
    }
}
