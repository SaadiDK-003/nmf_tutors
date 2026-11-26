<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ResetTemporaryPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_resets_temporary_password_and_can_authenticate(): void
    {
        $user = User::factory()->teacher()->create([
            'email' => 'moaaz.shah@nmftutors.com',
            'password' => 'old-password',
            'must_change_password' => false,
        ]);

        $this->artisan('nmf:reset-temporary-password', [
            'email' => 'Moaaz.Shah@nmftutors.com',
            '--force' => true,
        ])
            ->expectsOutputToContain('Password ready')
            ->expectsOutputToContain('Nmf-')
            ->assertSuccessful();

        $user->refresh();
        $this->assertTrue($user->must_change_password);
        $this->assertFalse(Auth::attempt([
            'email' => 'moaaz.shah@nmftutors.com',
            'password' => 'old-password',
        ]));
        Auth::logout();
    }

    public function test_command_fails_when_user_missing(): void
    {
        $this->artisan('nmf:reset-temporary-password', [
            'email' => 'missing@example.com',
            '--force' => true,
        ])->assertFailed();
    }

    public function test_command_fails_for_invalid_email(): void
    {
        $this->artisan('nmf:reset-temporary-password', [
            'email' => 'not-an-email',
            '--force' => true,
        ])->assertFailed();
    }

    public function test_command_can_set_exact_password_without_forced_change(): void
    {
        $user = User::factory()->student()->create([
            'email' => 'student@example.com',
            'password' => 'old-password',
            'must_change_password' => true,
        ]);

        $this->artisan('nmf:reset-temporary-password', [
            'email' => 'student@example.com',
            '--password' => 'Nmf-T30Thrtq04',
            '--force' => true,
        ])
            ->expectsOutputToContain('Nmf-T30Thrtq04')
            ->expectsOutputToContain('no forced change')
            ->assertSuccessful();

        $user->refresh();

        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Auth::attempt([
            'email' => 'student@example.com',
            'password' => 'Nmf-T30Thrtq04',
        ]));
        Auth::logout();
    }
}
