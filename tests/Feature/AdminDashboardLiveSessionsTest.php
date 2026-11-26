<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDashboardLiveSessionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_live_sessions_include_enrolled_student_names(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Saad Ahmad']);
        $student = User::factory()->student()->create(['name' => 'Omar Student']);

        $course = Course::query()->create([
            'title' => 'Saad Demo Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Saad Demo Course',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'meet_link' => 'https://meet.google.com/demo',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard', false)
                ->has('upcomingSessions', 1)
                ->where('upcomingSessions.0.course.students.0.name', 'Omar Student'));
    }
}
