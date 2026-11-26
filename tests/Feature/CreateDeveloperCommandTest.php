<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CreateDeveloperCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('nmf.developer_portal_emails', [
            'dev.saadahmad@gmail.com',
            'new.dev@example.com',
        ]);
    }

    public function test_command_creates_allowlisted_developer(): void
    {
        $this->artisan('nmf:create-developer', [
            'email' => 'New.Dev@example.com',
            '--name' => 'New Dev',
            '--password' => 'Password123!',
            '--force' => true,
        ])
            ->expectsOutputToContain('Developer created')
            ->expectsOutputToContain('Password123!')
            ->assertSuccessful();

        $user = User::query()->where('email', 'new.dev@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->isDeveloper());
        $this->assertTrue($user->canAccessDeveloperPortal());
        $this->assertTrue($user->is_active);
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Auth::attempt([
            'email' => 'new.dev@example.com',
            'password' => 'Password123!',
        ]));
        Auth::logout();
    }

    public function test_command_rejects_email_not_on_allowlist(): void
    {
        $this->artisan('nmf:create-developer', [
            'email' => 'outsider@example.com',
            '--force' => true,
        ])
            ->expectsOutputToContain('not on DEV_PORTAL_EMAILS')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'outsider@example.com']);
    }

    public function test_command_refuses_to_convert_existing_non_developer(): void
    {
        User::factory()->teacher()->create([
            'email' => 'new.dev@example.com',
        ]);

        $this->artisan('nmf:create-developer', [
            'email' => 'new.dev@example.com',
            '--force' => true,
        ])
            ->expectsOutputToContain('already belongs to a teacher')
            ->assertFailed();

        $this->assertSame(
            Role::Teacher,
            User::query()->where('email', 'new.dev@example.com')->value('role'),
        );
    }

    public function test_command_is_idempotent_when_developer_already_exists(): void
    {
        User::factory()->developer()->create([
            'email' => 'dev.saadahmad@gmail.com',
        ]);

        $this->artisan('nmf:create-developer', [
            'email' => 'dev.saadahmad@gmail.com',
            '--force' => true,
        ])
            ->expectsOutputToContain('Developer already exists')
            ->assertSuccessful();

        $this->assertSame(1, User::query()->where('email', 'dev.saadahmad@gmail.com')->count());
    }

    public function test_created_developer_is_hidden_from_admin_accounts_directory(): void
    {
        $admin = User::factory()->admin()->create();

        $this->artisan('nmf:create-developer', [
            'email' => 'new.dev@example.com',
            '--password' => 'Password123!',
            '--force' => true,
        ])->assertSuccessful();

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users', false)
                ->where('users', fn ($users) => collect($users)->every(
                    fn ($user) => ($user['email'] ?? null) !== 'new.dev@example.com'
                        && ($user['role'] ?? null) !== Role::Developer->value
                )));
    }
}
