<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ForceChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_must_change_password_is_redirected_after_login(): void
    {
        $user = User::factory()->teacher()->create([
            'password' => Hash::make('TempPass1!'),
            'must_change_password' => true,
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'TempPass1!',
        ])->assertRedirect(route('password.force-change'));

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('password.force-change'));
    }

    public function test_force_change_password_clears_flag_and_unlocks_portal(): void
    {
        $user = User::factory()->teacher()->create([
            'password' => Hash::make('TempPass1!'),
            'must_change_password' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post('/force-change-password', [
                'password' => 'NewSecurePass1!',
                'password_confirmation' => 'NewSecurePass1!',
            ])
            ->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('NewSecurePass1!', $user->password));

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_force_change_does_not_require_current_password(): void
    {
        $user = User::factory()->teacher()->create([
            'password' => Hash::make('TempPass1!'),
            'must_change_password' => true,
        ]);

        $this->actingAs($user)
            ->post('/force-change-password', [
                'password' => 'NewSecurePass1!',
                'password_confirmation' => 'NewSecurePass1!',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionDoesntHaveErrors('current_password');

        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_api_me_is_blocked_until_password_is_changed(): void
    {
        $user = User::factory()->teacher()->create([
            'password' => Hash::make('TempPass1!'),
            'must_change_password' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->getJson('/api/me')
            ->assertRedirect(route('password.force-change'));
    }
}
