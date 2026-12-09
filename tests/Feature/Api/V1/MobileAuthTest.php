<?php

namespace Tests\Feature\Api\V1;

use App\Enums\RegistrationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_is_public(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('version', 'v1');
    }

    public function test_student_can_login_and_fetch_me(): void
    {
        $student = User::factory()->student()->create([
            'email' => 'student@example.com',
            'password' => 'password',
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'student@example.com',
            'password' => 'password',
        ])->assertOk();

        $login->assertJsonPath('user.role', 'student')
            ->assertJsonPath('must_change_password', false)
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'student@example.com');
    }

    public function test_teacher_can_login_to_mobile(): void
    {
        User::factory()->teacher()->create([
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'teacher@example.com',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('user.role', 'teacher');
    }

    public function test_admin_can_login_to_mobile(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('user.role', 'admin');
    }

    public function test_developer_cannot_login_to_mobile(): void
    {
        User::factory()->developer()->create([
            'email' => 'dev@example.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'dev@example.com',
            'password' => 'password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_pending_student_cannot_login(): void
    {
        User::factory()->student()->create([
            'email' => 'pending@example.com',
            'password' => 'password',
            'is_active' => false,
            'registration_status' => RegistrationStatus::Pending,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pending@example.com',
            'password' => 'password',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Your student application is pending admin review.');
    }

    public function test_must_change_password_returns_conflict_until_updated(): void
    {
        $student = User::factory()->student()->create([
            'must_change_password' => true,
        ]);

        Sanctum::actingAs($student);

        $this->getJson('/api/v1/dashboard')
            ->assertStatus(409)
            ->assertJsonPath('must_change_password', true);

        $this->postJson('/api/v1/auth/password', [
            'password' => 'NewPassword1!',
            'password_confirmation' => 'NewPassword1!',
        ])->assertOk()
            ->assertJsonPath('must_change_password', false);

        $this->assertFalse($student->fresh()->must_change_password);

        $this->getJson('/api/v1/dashboard')->assertOk();
    }

    public function test_logout_revokes_current_token(): void
    {
        $student = User::factory()->student()->create([
            'email' => 'logout@example.com',
            'password' => 'password',
        ]);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'logout@example.com',
            'password' => 'password',
        ])->json('token');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertSame(0, $student->fresh()->tokens()->count());

        Auth::forgetGuards();
        $this->flushHeaders();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }
}
