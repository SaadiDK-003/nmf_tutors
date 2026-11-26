<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Notifications\ClassMissedNotification;
use App\Services\SessionAttendanceTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AutoMissedAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_join_records_present_with_joined_at(): void
    {
        [$student, $session] = $this->studentWithLiveSession();

        $this->actingAs($student)
            ->get(route('sessions.join', $session))
            ->assertRedirect('https://meet.google.com/live-room-abc');

        $row = SessionAttendance::query()
            ->where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->first();

        $this->assertNotNull($row);
        $this->assertSame('present', $row->status);
        $this->assertNotNull($row->joined_at);
        $this->assertNull($row->marked_by);
    }

    public function test_ended_class_without_join_is_auto_marked_absent(): void
    {
        Notification::fake();

        [$student, $session] = $this->studentWithLiveSession(
            startsAt: now()->subHour(),
            endsAt: now()->subMinutes(5),
        );

        $result = app(SessionAttendanceTracker::class)->markMissedForSession($session->fresh());

        $this->assertSame(1, $result);

        $row = SessionAttendance::query()
            ->where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->first();

        $this->assertNotNull($row);
        $this->assertSame('absent', $row->status);
        $this->assertNull($row->joined_at);
        Notification::assertSentTo($student, ClassMissedNotification::class);
    }

    public function test_student_who_joined_is_not_auto_marked_absent(): void
    {
        Notification::fake();

        [$student, $session] = $this->studentWithLiveSession(
            startsAt: now()->subHour(),
            endsAt: now()->subMinutes(5),
        );

        app(SessionAttendanceTracker::class)->recordStudentMeetJoin($session, $student);

        $result = app(SessionAttendanceTracker::class)->markMissedForSession($session->fresh());

        $this->assertSame(0, $result);
        $this->assertSame(
            'present',
            SessionAttendance::query()
                ->where('class_session_id', $session->id)
                ->where('student_id', $student->id)
                ->value('status'),
        );
        $this->assertSame('completed', $session->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_ended_class_where_everyone_joined_is_marked_completed(): void
    {
        Notification::fake();

        [$student, $session] = $this->studentWithLiveSession(
            startsAt: now()->subHour(),
            endsAt: now()->subMinutes(5),
        );

        app(SessionAttendanceTracker::class)->recordStudentMeetJoin($session, $student);
        $this->assertSame('scheduled', $session->fresh()->status);

        app(SessionAttendanceTracker::class)->markMissedForSession($session->fresh());

        $this->assertSame('completed', $session->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_teacher_manual_mark_is_not_overwritten_by_auto_absent(): void
    {
        Notification::fake();

        [$student, $session, $teacher] = $this->studentWithLiveSession(
            startsAt: now()->subHour(),
            endsAt: now()->subMinutes(5),
            withTeacher: true,
        );

        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'excused',
            'marked_by' => $teacher->id,
        ]);

        $result = app(SessionAttendanceTracker::class)->markMissedForSession($session->fresh());

        $this->assertSame(0, $result);
        $this->assertSame(
            'excused',
            SessionAttendance::query()
                ->where('class_session_id', $session->id)
                ->where('student_id', $student->id)
                ->value('status'),
        );
        Notification::assertNothingSent();
    }

    public function test_mark_missed_command_runs(): void
    {
        [$student, $session] = $this->studentWithLiveSession(
            startsAt: now()->subHour(),
            endsAt: now()->subMinutes(5),
        );

        $this->artisan('nmf:mark-missed-attendance')
            ->assertSuccessful();

        $this->assertDatabaseHas('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'absent',
        ]);
    }

    /**
     * @return array{0: User, 1: ClassSession}|array{0: User, 1: ClassSession, 2: User}
     */
    private function studentWithLiveSession(
        $startsAt = null,
        $endsAt = null,
        bool $withTeacher = false,
    ): array {
        $startsAt ??= now()->addMinutes(5);
        $endsAt ??= $startsAt->copy()->addHour();

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Quran',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Live practice',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'meet_link' => 'https://meet.google.com/live-room-abc',
            'meet_is_demo' => true,
            'status' => 'scheduled',
        ]);

        if ($withTeacher) {
            return [$student, $session, $teacher];
        }

        return [$student, $session];
    }
}
