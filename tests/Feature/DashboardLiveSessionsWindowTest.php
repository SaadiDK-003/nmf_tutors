<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\MeetJoinGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardLiveSessionsWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_includes_session_within_join_early_window(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Early Window Course',
            'teacher_id' => $teacher->id,
        ]);

        $early = app(MeetJoinGate::class)->earlyMinutes();

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Joinable soon',
            'starts_at' => now()->addMinutes(max(1, $early - 2)),
            'ends_at' => now()->addHours(2),
            'meet_link' => 'https://meet.google.com/early',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard', false)
                ->has('upcomingSessions', 1)
                ->where('upcomingSessions.0.title', 'Joinable soon'));
    }

    public function test_admin_dashboard_excludes_session_outside_join_early_window(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Later Course',
            'teacher_id' => $teacher->id,
        ]);

        $early = app(MeetJoinGate::class)->earlyMinutes();

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Too far out',
            'starts_at' => now()->addMinutes($early + 15),
            'ends_at' => now()->addHours(2),
            'meet_link' => 'https://meet.google.com/later',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard', false)
                ->has('upcomingSessions', 0));
    }

    public function test_teacher_dashboard_includes_session_within_join_early_window(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Teacher Early Course',
            'teacher_id' => $teacher->id,
        ]);

        $early = app(MeetJoinGate::class)->earlyMinutes();

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Teacher joinable',
            'starts_at' => now()->addMinutes(max(1, $early - 2)),
            'ends_at' => now()->addHours(2),
            'meet_link' => 'https://meet.google.com/teacher-early',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Teacher/Dashboard', false)
                ->has('upcomingSessions', 1)
                ->where('upcomingSessions.0.title', 'Teacher joinable'));
    }

    public function test_student_dashboard_includes_session_within_join_early_window(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Student Early Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $early = app(MeetJoinGate::class)->earlyMinutes();

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Student joinable',
            'starts_at' => now()->addMinutes(max(1, $early - 2)),
            'ends_at' => now()->addHours(2),
            'meet_link' => 'https://meet.google.com/student-early',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Dashboard', false)
                ->has('upcomingSessions', 1)
                ->where('upcomingSessions.0.title', 'Student joinable'));
    }

    public function test_student_dashboard_excludes_session_outside_join_early_window(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Student Later Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $early = app(MeetJoinGate::class)->earlyMinutes();

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Student too far',
            'starts_at' => now()->addMinutes($early + 15),
            'ends_at' => now()->addHours(2),
            'meet_link' => 'https://meet.google.com/student-later',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Dashboard', false)
                ->has('upcomingSessions', 0));
    }
}
