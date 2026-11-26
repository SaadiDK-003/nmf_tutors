<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginEmailNormalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_accepts_email_with_mixed_case_and_trailing_spaces(): void
    {
        $user = User::factory()->teacher()->create([
            'email' => 'moaaz.shah@nmftutors.com',
            'password' => 'password',
            'must_change_password' => false,
        ]);

        $this->post('/login', [
            'email' => '  Moaaz.Shah@NMFTUTORS.com  ',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_strips_spaces_inside_email_local_part(): void
    {
        $user = User::factory()->teacher()->create([
            'email' => 'moaaz.shah@nmftutors.com',
            'password' => 'password',
            'must_change_password' => false,
        ]);

        $this->post('/login', [
            'email' => 'moaaz. shah@nmftutors.com',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_model_stores_email_lowercase(): void
    {
        $user = User::factory()->student()->create([
            'email' => 'Syedalaraibh2002@Gmail.com',
            'notification_email' => 'Parent.Notify@Example.COM',
        ]);

        $this->assertSame('syedalaraibh2002@gmail.com', $user->fresh()->email);
        $this->assertSame('parent.notify@example.com', $user->fresh()->notification_email);
    }

    public function test_admin_create_stores_email_lowercase(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'Laraib Student',
                'email' => 'Syedalaraibh2002@Gmail.com',
                'password' => 'Password1!',
                'role' => Role::Student->value,
            ])
            ->assertRedirect('/admin/users');

        $this->assertDatabaseHas('users', [
            'email' => 'syedalaraibh2002@gmail.com',
            'role' => Role::Student->value,
        ]);
    }

    public function test_login_succeeds_when_legacy_stored_email_has_mixed_case(): void
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Legacy Mixed',
            'email' => 'Syedalaraibh2003@gmail.com',
            'password' => Hash::make('Nmf-TempPass12'),
            'must_change_password' => true,
            'role' => Role::Teacher->value,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::query()->findOrFail($id);

        $this->post('/login', [
            'email' => 'syedalaraibh2003@gmail.com',
            'password' => 'Nmf-TempPass12',
        ])->assertRedirect('/force-change-password');

        $this->assertAuthenticatedAs($user);
    }
}
