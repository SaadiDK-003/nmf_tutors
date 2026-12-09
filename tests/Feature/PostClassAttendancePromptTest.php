<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\SessionAttendanceTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PostClassAttendancePromptTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_attendance_prompt_stays_disabled(): void
    {
        config(['nmf.attendance_prompt_enabled' => true]);

        [$teacher, , , $session] = $this->teacherWithEndedClass();

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingAttendanceSession', null)
                ->where('attendancePromptCheckAt', null));

        $this->assertDatabaseMissing('session_attendances', [
            'class_session_id' => $session->id,
            'marked_by' => $teacher->id,
        ]);
    }

    public function test_auto_absent_still_runs_for_teachers_without_prompt(): void
    {
        [$teacher, $joinedStudent, $missedStudent, $session] = $this->teacherWithEndedClass();

        app(SessionAttendanceTracker::class)->recordStudentMeetJoin($session, $joinedStudent);
        app(SessionAttendanceTracker::class)->markMissedForSession($session);

        $this->assertDatabaseHas('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $joinedStudent->id,
            'status' => 'present',
        ]);

        $this->assertDatabaseHas('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $missedStudent->id,
            'status' => 'absent',
        ]);

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingAttendanceSession', null));
    }

    public function test_admin_saving_attendance_completes_session_and_only_absent_gets_missed_alert(): void
    {
        $admin = User::factory()->admin()->create();
        [, $present, $absent, $session] = $this->teacherWithEndedClass();

        $this->actingAs($admin)
            ->post("/progress/{$session->id}/attendance", [
                'attendances' => [
                    ['student_id' => $present->id, 'status' => 'present'],
                    ['student_id' => $absent->id, 'status' => 'absent'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('class_sessions', [
            'id' => $session->id,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $present->id,
            'status' => 'present',
            'marked_by' => $admin->id,
        ]);

        $this->assertDatabaseHas('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $absent->id,
            'status' => 'absent',
            'marked_by' => $admin->id,
        ]);

        $this->actingAs($absent)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->has('missed', 1)
                ->where('missed.0.class_session_id', $session->id));

        $this->actingAs($present)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->has('missed', 0));
    }

    /**
     * @return array{0: User, 1: User, 2: User, 3: ClassSession}
     */
    private function teacherWithEndedClass(
        ?Carbon $startsAt = null,
        ?Carbon $endsAt = null,
        string $title = 'HTML Basics',
    ): array {
        $teacher = User::factory()->teacher()->create();
        $present = User::factory()->student()->create(['name' => 'Omar Student']);
        $absent = User::factory()->student()->create(['name' => 'Saad Student']);
        $course = Course::query()->create([
            'title' => 'HTML Basics',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach([$present->id, $absent->id]);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => $title,
            'starts_at' => $startsAt ?? now()->subHours(2),
            'ends_at' => $endsAt ?? now()->subHour(),
            'meet_link' => 'https://meet.google.com/demo',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        return [$teacher, $present, $absent, $session];
    }
}
