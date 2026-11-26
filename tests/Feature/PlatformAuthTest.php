<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_users_can_log_in_and_reach_role_dashboard(): void
    {
        $teacher = User::factory()->teacher()->create([
            'email' => 'teacher@example.com',
        ]);

        $this->post('/login', [
            'email' => 'teacher@example.com',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_admin_can_create_course_and_teacher_can_schedule_session(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)->post('/admin/courses', $this->courseTimetablePayload([
            'title' => 'Tajweed Lab',
            'description' => 'Practice sessions',
            'teacher_id' => $teacher->id,
            'student_ids' => [$student->id],
            'days_of_week' => ['mon', 'wed'],
            'meet_link' => 'https://meet.google.com/live-practice',
        ]))->assertRedirect('/admin/courses');

        $course = Course::query()->where('title', 'Tajweed Lab')->firstOrFail();
        $this->assertTrue($course->students()->whereKey($student->id)->exists());

        $this->assertDatabaseHas('class_sessions', [
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Tajweed Lab',
            'session_kind' => 'proper',
            'source' => 'schedule',
            'meet_link' => 'https://meet.google.com/live-practice',
        ]);
    }

    public function test_student_cannot_access_admin_routes(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get('/admin/users')
            ->assertForbidden();
    }
}
