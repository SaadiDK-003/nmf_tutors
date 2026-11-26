<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Services\SessionAttendanceTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PostClassAttendancePromptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Existing prompt tests exercise the feature when re-enabled.
        config(['nmf.attendance_prompt_enabled' => true]);
    }

    public function test_attendance_prompt_is_hidden_when_disabled_by_config(): void
    {
        config(['nmf.attendance_prompt_enabled' => false]);

        [$teacher, , , $session] = $this->teacherWithEndedClass(
            startsAt: now()->subMinutes(30),
            endsAt: now()->addMinutes(30),
        );

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingAttendanceSession', null)
                ->where('attendancePromptCheckAt', null));

        $this->assertDatabaseMissing('session_attendances', [
            'class_session_id' => $session->id,
        ]);
    }

    public function test_teacher_sees_pending_attendance_prompt_for_ended_unmarked_class(): void
    {
        [$teacher, $present, $absent, $session] = $this->teacherWithEndedClass();

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingAttendanceSession.id', $session->id)
                ->has('pendingAttendanceSession.students', 2)
                ->where('attendancePromptCheckAt', null));
    }

    public function test_attendance_prompt_prefills_absent_for_students_who_did_not_join(): void
    {
        [$teacher, $joinedStudent, $missedStudent, $session] = $this->teacherWithEndedClass();

        app(SessionAttendanceTracker::class)->recordStudentMeetJoin($session, $joinedStudent);

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingAttendanceSession.id', $session->id)
                ->where('pendingAttendanceSession.students.0.id', $joinedStudent->id)
                ->where('pendingAttendanceSession.students.0.suggested_status', 'present')
                ->where('pendingAttendanceSession.students.0.joined', true)
                ->where('pendingAttendanceSession.students.1.id', $missedStudent->id)
                ->where('pendingAttendanceSession.students.1.suggested_status', 'absent')
                ->where('pendingAttendanceSession.students.1.joined', false));

        $this->assertDatabaseHas('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $missedStudent->id,
            'status' => 'absent',
        ]);
    }

    public function test_join_tracking_alone_does_not_hide_teacher_attendance_prompt(): void
    {
        [$teacher, $joinedStudent, , $session] = $this->teacherWithEndedClass();

        app(SessionAttendanceTracker::class)->recordStudentMeetJoin($session, $joinedStudent);

        $this->assertTrue(
            SessionAttendance::query()->where('class_session_id', $session->id)->exists(),
        );

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingAttendanceSession.id', $session->id));
    }

    public function test_teacher_gets_attendance_prompt_check_at_for_live_unmarked_class(): void
    {
        [$teacher, , , $session] = $this->teacherWithEndedClass(
            startsAt: now()->subMinutes(30),
            endsAt: now()->addMinutes(30),
        );

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingAttendanceSession', null)
                ->where('attendancePromptCheckAt', $session->fresh()->ends_at->toIso8601String()));
    }

    public function test_attendance_prompt_check_at_is_null_when_no_live_class(): void
    {
        [$teacher] = $this->teacherWithEndedClass(
            startsAt: now()->subHours(28),
            endsAt: now()->subHours(26),
        );

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingAttendanceSession', null)
                ->where('attendancePromptCheckAt', null));
    }

    public function test_teacher_does_not_see_prompt_for_classes_older_than_24_hours(): void
    {
        [$teacher, $present, $absent] = $this->teacherWithEndedClass(
            startsAt: now()->subHours(28),
            endsAt: now()->subHours(26),
        );

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingAttendanceSession', null));
    }

    public function test_teacher_sees_most_recent_ended_class_when_multiple_pending(): void
    {
        [$teacher, $present, $absent, $older] = $this->teacherWithEndedClass(
            startsAt: now()->subHours(5),
            endsAt: now()->subHours(4),
            title: 'Older today class',
        );

        $newer = ClassSession::query()->create([
            'course_id' => $older->course_id,
            'teacher_id' => $teacher->id,
            'title' => 'Newer today class',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'meet_link' => 'https://meet.google.com/newer',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingAttendanceSession.id', $newer->id));
    }

    public function test_dismiss_hides_prompt_for_rest_of_login_session(): void
    {
        [$teacher, , , $session] = $this->teacherWithEndedClass();

        $this->actingAs($teacher)
            ->post("/progress/{$session->id}/attendance-prompt/dismiss")
            ->assertRedirect();

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingAttendanceSession', null));
    }

    public function test_saving_attendance_completes_session_and_only_absent_gets_missed_alert(): void
    {
        [$teacher, $present, $absent, $session] = $this->teacherWithEndedClass();

        $this->actingAs($teacher)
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
        ]);

        $this->assertDatabaseHas('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $absent->id,
            'status' => 'absent',
        ]);

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingAttendanceSession', null));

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
