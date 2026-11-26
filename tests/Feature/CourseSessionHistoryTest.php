<?php

namespace Tests\Feature;

use App\Enums\SessionKind;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CourseSessionHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_course_session_history(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create(['name' => 'Sara Student']);

        $course = Course::query()->create([
            'title' => 'Quran Foundations',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Week 1',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'meet_link' => 'https://meet.google.com/abc-defg-hij',
            'meet_is_demo' => true,
            'status' => 'scheduled',
            'session_kind' => SessionKind::Proper,
        ]);

        $this->actingAs($admin)
            ->get('/admin/courses/'.$course->id.'/sessions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/CourseSessions', false)
                ->where('course.title', 'Quran Foundations')
                ->where('course.students.0.name', 'Sara Student')
                ->where('sessions.0.title', 'Week 1')
                ->where('sessions.0.teacher_attendance_status', 'upcoming')
                ->where('sessions.0.meet_link', 'https://meet.google.com/abc-defg-hij')
                ->missing('sessions.0.session_kind'));
    }

    public function test_session_history_lists_past_sessions_before_upcoming(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'History Order Course',
            'teacher_id' => $teacher->id,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Upcoming class',
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHour(),
            'meet_link' => 'https://meet.google.com/upcoming',
            'meet_is_demo' => true,
            'status' => 'scheduled',
            'session_kind' => SessionKind::Proper,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Past class',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDays(2)->addHour(),
            'meet_link' => 'https://meet.google.com/past',
            'meet_is_demo' => true,
            'status' => 'completed',
            'session_kind' => SessionKind::Proper,
        ]);

        $this->actingAs($admin)
            ->get('/admin/courses/'.$course->id.'/sessions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/CourseSessions', false)
                ->has('sessions', 2)
                ->where('sessions.0.title', 'Past class')
                ->where('sessions.1.title', 'Upcoming class'));
    }

    public function test_session_history_orders_past_sessions_oldest_first(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Past Ascending Course',
            'teacher_id' => $teacher->id,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Newer past',
            'starts_at' => now()->subDays(1),
            'ends_at' => now()->subDays(1)->addHour(),
            'meet_link' => 'https://meet.google.com/newer-past',
            'meet_is_demo' => true,
            'status' => 'completed',
            'session_kind' => SessionKind::Proper,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Older past',
            'starts_at' => now()->subDays(5),
            'ends_at' => now()->subDays(5)->addHour(),
            'meet_link' => 'https://meet.google.com/older-past',
            'meet_is_demo' => true,
            'status' => 'completed',
            'session_kind' => SessionKind::Proper,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Soon upcoming',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'meet_link' => 'https://meet.google.com/soon',
            'meet_is_demo' => true,
            'status' => 'scheduled',
            'session_kind' => SessionKind::Proper,
        ]);

        $this->actingAs($admin)
            ->get('/admin/courses/'.$course->id.'/sessions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/CourseSessions', false)
                ->has('sessions', 3)
                ->where('sessions.0.title', 'Older past')
                ->where('sessions.1.title', 'Newer past')
                ->where('sessions.2.title', 'Soon upcoming'));
    }

    public function test_session_history_exposes_teacher_attendance_status(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Attendance Signal Course',
            'teacher_id' => $teacher->id,
        ]);

        $absent = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Teacher missed',
            'starts_at' => now()->subDay()->setTime(17, 0),
            'ends_at' => now()->subDay()->setTime(18, 0),
            'meet_link' => 'https://meet.google.com/missed',
            'status' => 'completed',
            'session_kind' => SessionKind::Proper,
            'teacher_joined_at' => null,
        ]);

        $present = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Teacher joined',
            'starts_at' => now()->subDays(2)->setTime(17, 0),
            'ends_at' => now()->subDays(2)->setTime(18, 0),
            'meet_link' => 'https://meet.google.com/joined',
            'status' => 'completed',
            'session_kind' => SessionKind::Proper,
            'teacher_joined_at' => now()->subDays(2)->setTime(17, 2),
        ]);

        $this->actingAs($admin)
            ->get('/admin/courses/'.$course->id.'/sessions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/CourseSessions', false)
                ->has('sessions', 2)
                ->where('sessions.0.id', $present->id)
                ->where('sessions.0.teacher_attendance_status', 'present')
                ->where('sessions.0.status', 'completed')
                ->where('sessions.1.id', $absent->id)
                ->where('sessions.1.teacher_attendance_status', 'absent')
                ->where('sessions.1.status', 'completed'));
    }

    public function test_teacher_cannot_open_admin_course_session_history(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Math',
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($teacher)
            ->get('/admin/courses/'.$course->id.'/sessions')
            ->assertForbidden();
    }
}
