<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TeacherMeetJoinAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_join_records_teacher_joined_at(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Tajweed',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Live class',
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addHour(),
            'meet_link' => 'https://meet.google.com/teacher-room',
            'status' => 'scheduled',
        ]);

        $this->actingAs($teacher)
            ->get(route('sessions.join', $session))
            ->assertRedirect('https://meet.google.com/teacher-room');

        $session->refresh();
        $this->assertNotNull($session->teacher_joined_at);
        $this->assertTrue($session->teacherWasPresent());
    }

    public function test_teacher_cannot_join_or_mark_attendance_before_join_window(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Future gate',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Later tonight',
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
            'meet_link' => 'https://meet.google.com/too-early-teacher',
            'status' => 'scheduled',
        ]);

        $this->actingAs($teacher)
            ->from('/dashboard')
            ->get(route('sessions.join', $session))
            ->assertRedirect('/dashboard');

        $this->assertNull($session->fresh()->teacher_joined_at);
        $this->assertSame('upcoming', $session->fresh()->teacherAttendanceStatus());
    }

    public function test_artisan_meet_record_join_marks_teacher_without_login(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Dev record',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Dev record class',
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addMinutes(55),
            'meet_link' => 'https://meet.google.com/dev-record',
            'status' => 'scheduled',
        ]);

        $this->artisan('meet:record-join', ['session' => $session->id])
            ->assertSuccessful();

        $this->assertNotNull($session->fresh()->teacher_joined_at);

        $this->artisan('meet:record-join', ['session' => $session->id, '--clear' => true])
            ->assertSuccessful();

        $this->assertNull($session->fresh()->teacher_joined_at);
    }

    public function test_teacher_live_dashboard_join_records_attendance(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Mathematics Advance',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Mathematics Advance',
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addMinutes(25),
            'meet_link' => 'https://meet.google.com/math-live',
            'status' => 'scheduled',
        ]);

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Teacher/Dashboard', false)
                ->has('upcomingSessions', 1)
                ->where('upcomingSessions.0.id', $session->id)
                ->where('upcomingSessions.0.meet_link', 'https://meet.google.com/math-live'));

        $this->actingAs($teacher)
            ->get('/sessions/'.$session->id.'/join')
            ->assertRedirect('https://meet.google.com/math-live');

        $this->assertNotNull($session->fresh()->teacher_joined_at);
    }

    public function test_teacher_join_is_idempotent(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Arabic',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $firstJoin = now()->subMinutes(10)->startOfSecond();
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Idempotent',
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addHour(),
            'meet_link' => 'https://meet.google.com/idempotent',
            'status' => 'scheduled',
            'teacher_joined_at' => $firstJoin,
        ]);

        $this->actingAs($teacher)
            ->get(route('sessions.join', $session))
            ->assertRedirect('https://meet.google.com/idempotent');

        $session->refresh();
        $this->assertSame(
            $firstJoin->toDateTimeString(),
            $session->teacher_joined_at->toDateTimeString(),
        );
    }

    public function test_teacher_without_join_is_absent_for_ledger(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'English',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'No show',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'meet_link' => 'https://meet.google.com/no-show',
            'status' => 'completed',
        ]);

        $this->assertFalse($session->teacherWasPresent());
        $this->assertSame('absent', $session->teacherAttendanceStatus());
    }

    public function test_live_class_without_join_is_pending_until_class_ends(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Science',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Ongoing',
            'starts_at' => now()->subMinutes(15),
            'ends_at' => now()->addMinutes(45),
            'meet_link' => 'https://meet.google.com/ongoing',
            'status' => 'scheduled',
        ]);

        $this->assertFalse($session->teacherWasPresent());
        $this->assertTrue($session->teacherAttendanceIsPending());
        $this->assertFalse($session->teacherAttendanceIsUpcoming());
        $this->assertSame('pending', $session->teacherAttendanceStatus());
    }

    public function test_future_class_without_join_is_upcoming_not_pending(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'History',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Later',
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
            'meet_link' => 'https://meet.google.com/later',
            'status' => 'scheduled',
        ]);

        $this->assertFalse($session->teacherWasPresent());
        $this->assertFalse($session->teacherAttendanceIsPending());
        $this->assertTrue($session->teacherAttendanceIsUpcoming());
        $this->assertSame('upcoming', $session->teacherAttendanceStatus());
    }
}
