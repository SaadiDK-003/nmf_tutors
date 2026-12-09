<?php

namespace Tests\Feature\Api\V1;

use App\Enums\RegistrationStatus;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileAdminApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_load_dashboard_and_users(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Ada Teacher']);
        $course = Course::query()->create([
            'title' => 'Admin Course',
            'teacher_id' => $teacher->id,
        ]);
        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Tomorrow',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/admin-test',
            'meet_is_demo' => true,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.courses', 1)
            ->assertJsonPath('upcoming_sessions.0.title', 'Tomorrow')
            ->assertJsonPath('upcoming_sessions.0.can_join', true);

        $this->getJson('/api/v1/admin/users?search=Ada')
            ->assertOk()
            ->assertJsonPath('users.0.name', 'Ada Teacher');
    }

    public function test_admin_can_join_upcoming_session_outside_student_window(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Support Course',
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Later today',
            'starts_at' => now()->addHours(3),
            'ends_at' => now()->addHours(4),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/admin-support',
            'meet_is_demo' => true,
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/admin/sessions/'.$session->id.'/join')
            ->assertOk()
            ->assertJsonPath('can_join', true)
            ->assertJsonPath('meet_url', 'https://meet.google.com/admin-support');
    }

    public function test_admin_can_activate_and_deactivate_user(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['is_active' => true]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/admin/users/'.$student->id.'/deactivate')
            ->assertOk()
            ->assertJsonPath('user.is_active', false);

        $this->assertFalse($student->fresh()->is_active);

        $this->postJson('/api/v1/admin/users/'.$student->id.'/activate')
            ->assertOk()
            ->assertJsonPath('user.is_active', true);
    }

    public function test_admin_can_approve_pending_teacher_application(): void
    {
        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->teacher()->create([
            'is_active' => false,
            'registration_status' => RegistrationStatus::Pending,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/applications')
            ->assertOk()
            ->assertJsonPath('counts.teacher', 1);

        $this->postJson('/api/v1/admin/applications/'.$applicant->id.'/approve')
            ->assertOk()
            ->assertJsonPath('message', 'Teacher approved.')
            ->assertJsonStructure(['temp_password', 'login_email']);

        $this->assertTrue($applicant->fresh()->is_active);
        $this->assertSame(RegistrationStatus::Approved, $applicant->fresh()->registration_status);
    }

    public function test_teacher_cannot_access_admin_api(): void
    {
        $teacher = User::factory()->teacher()->create();
        Sanctum::actingAs($teacher);

        $this->getJson('/api/v1/admin/dashboard')->assertForbidden();
    }
}
