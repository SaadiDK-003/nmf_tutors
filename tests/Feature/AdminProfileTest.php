<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_update_own_profile(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Old Name',
            'email' => 'old.admin@example.com',
        ]);

        $this->actingAs($admin)
            ->get('/admin/profile')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Profile', false)
                ->where('profile.name', 'Old Name')
                ->where('profile.email', 'old.admin@example.com'));

        $this->actingAs($admin)
            ->put('/admin/profile', [
                'name' => 'New Name',
                'email' => 'new.admin@example.com',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect('/admin/profile');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'name' => 'New Name',
            'email' => 'new.admin@example.com',
        ]);
    }

    public function test_non_admin_cannot_access_admin_profile(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->get('/admin/profile')
            ->assertForbidden();
    }
}
