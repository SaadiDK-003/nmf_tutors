<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\SessionAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClassAttendanceLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_class_attendance_ledger(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Qur’an',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Week 1',
            'starts_at' => now()->subDay()->setTime(16, 30),
            'ends_at' => now()->subDay()->setTime(17, 30),
            'meet_link' => 'https://meet.google.com/ledger-room',
            'status' => 'completed',
            'teacher_joined_at' => null,
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'present',
            'joined_at' => now()->subDay()->setTime(16, 32),
            'notes' => 'Joined Meet via portal',
        ]);

        $this->actingAs($admin)
            ->get('/admin/class-attendance?'.http_build_query([
                'from' => now()->subDays(7)->toDateString(),
                'to' => now()->toDateString(),
                'teacher_id' => $teacher->id,
                'student_id' => $student->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ClassAttendance', false)
                ->where('teacherSummary.scheduled', 1)
                ->where('teacherSummary.teacher_absent', 1)
                ->where('teacherSummary.teacher_pending', 0)
                ->where('teacherSummary.teacher_upcoming', 0)
                ->where('studentSummary.present', 1)
                ->where('studentSummary.teacher_no_shows_while_present', 1)
                ->has('sessions', 1)
                ->where('sessions.0.teacher_attendance_status', 'absent')
                ->where('sessions.0.student_status', 'present'));
    }

    public function test_live_class_without_teacher_join_is_pending_not_absent(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'English',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Live now',
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addMinutes(50),
            'meet_link' => 'https://meet.google.com/live-now',
            'status' => 'scheduled',
            'teacher_joined_at' => null,
        ]);

        $this->actingAs($admin)
            ->get('/admin/class-attendance?'.http_build_query([
                'from' => now()->toDateString(),
                'to' => now()->toDateString(),
                'teacher_id' => $teacher->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ClassAttendance', false)
                ->where('teacherSummary.scheduled', 1)
                ->where('teacherSummary.teacher_pending', 1)
                ->where('teacherSummary.teacher_upcoming', 0)
                ->where('teacherSummary.teacher_absent', 0)
                ->where('teacherSummary.teacher_present', 0)
                ->where('sessions.0.teacher_attendance_status', 'pending'));
    }

    public function test_future_class_without_teacher_join_is_upcoming_not_pending(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Math',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Later tonight',
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
            'meet_link' => 'https://meet.google.com/later-tonight',
            'status' => 'scheduled',
            'teacher_joined_at' => null,
        ]);

        $this->actingAs($admin)
            ->get('/admin/class-attendance?'.http_build_query([
                'from' => now()->toDateString(),
                'to' => now()->toDateString(),
                'teacher_id' => $teacher->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ClassAttendance', false)
                ->where('teacherSummary.scheduled', 1)
                ->where('teacherSummary.teacher_upcoming', 1)
                ->where('teacherSummary.teacher_pending', 0)
                ->where('teacherSummary.teacher_absent', 0)
                ->where('sessions.0.teacher_attendance_status', 'upcoming'));
    }

    public function test_ended_class_with_no_joins_auto_marks_students_absent_on_ledger(): void
    {
        config(['nmf.attendance_prompt_enabled' => false]);

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Physics',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'No-shows',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'meet_link' => 'https://meet.google.com/no-shows',
            'status' => 'scheduled',
            'teacher_joined_at' => null,
        ]);

        $this->actingAs($admin)
            ->get('/admin/class-attendance?'.http_build_query([
                'from' => now()->toDateString(),
                'to' => now()->toDateString(),
                'teacher_id' => $teacher->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ClassAttendance', false)
                ->where('sessions.0.teacher_attendance_status', 'absent')
                ->where('sessions.0.students_present', 0)
                ->where('sessions.0.students_absent', 1));

        $this->assertDatabaseHas('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'absent',
        ]);
    }

    public function test_admin_can_override_teacher_attendance(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Math',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Makeup',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->subDay()->addHour(),
            'meet_link' => 'https://meet.google.com/override',
            'status' => 'completed',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.class-attendance.teacher.update', $session), [
                'teacher_attendance_override' => 'present',
                'teacher_attendance_note' => 'Joined via phone call confirmed by parent',
            ])
            ->assertRedirect();

        $session->refresh();
        $this->assertSame('present', $session->teacher_attendance_override);
        $this->assertTrue($session->teacherWasPresent());
        $this->assertSame('Joined via phone call confirmed by parent', $session->teacher_attendance_note);
    }

    public function test_general_search_matches_session_id_course_and_teacher(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Mohsin Zaki']);
        $otherTeacher = User::factory()->teacher()->create(['name' => 'Other Tutor']);
        $student = User::factory()->student()->create(['name' => 'Moaaz Shah']);
        $course = Course::query()->create([
            'title' => 'Moaaz Shah Math classes',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $otherCourse = Course::query()->create([
            'title' => 'English IO',
            'description' => null,
            'teacher_id' => $otherTeacher->id,
        ]);
        $course->students()->attach($student->id);

        $match = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Moaaz Shah Math classes',
            'starts_at' => now()->subDay()->setTime(17, 0),
            'ends_at' => now()->subDay()->setTime(18, 0),
            'meet_link' => 'https://meet.google.com/search-match',
            'status' => 'completed',
            'teacher_joined_at' => now()->subDay()->setTime(17, 2),
        ]);

        ClassSession::query()->create([
            'course_id' => $otherCourse->id,
            'teacher_id' => $otherTeacher->id,
            'title' => 'English IO',
            'starts_at' => now()->subDay()->setTime(19, 0),
            'ends_at' => now()->subDay()->setTime(20, 0),
            'meet_link' => 'https://meet.google.com/search-other',
            'status' => 'completed',
            'teacher_joined_at' => now()->subDay()->setTime(19, 1),
        ]);

        $range = [
            'from' => now()->subDays(7)->toDateString(),
            'to' => now()->toDateString(),
        ];

        $this->actingAs($admin)
            ->get('/admin/class-attendance?'.http_build_query($range + ['q' => (string) $match->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ClassAttendance', false)
                ->has('sessions', 1)
                ->where('sessions.0.id', $match->id)
                ->where('filters.q', (string) $match->id));

        $this->actingAs($admin)
            ->get('/admin/class-attendance?'.http_build_query($range + ['q' => 'Moaaz Shah Math']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('sessions', 1)
                ->where('sessions.0.id', $match->id));

        $this->actingAs($admin)
            ->get('/admin/class-attendance?'.http_build_query($range + ['q' => 'Mohsin']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('sessions', 1)
                ->where('sessions.0.id', $match->id));

        $this->actingAs($admin)
            ->get('/admin/class-attendance?'.http_build_query($range + [
                'teacher_id' => $teacher->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('sessions', 1)
                ->where('sessions.0.id', $match->id)
                ->where('filters.q', null));
    }
}
