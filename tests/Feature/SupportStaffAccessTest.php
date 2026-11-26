<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SupportStaffAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_support_staff(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'Ops Support',
                'email' => 'ops-support@example.com',
                'password' => 'password123',
                'role' => Role::Admin->value,
                'admin_role' => AdminRole::Support->value,
            ])
            ->assertRedirect('/admin/users');

        $this->assertDatabaseHas('users', [
            'email' => 'ops-support@example.com',
            'role' => Role::Admin->value,
            'admin_role' => AdminRole::Support->value,
        ]);
    }

    public function test_support_staff_cannot_create_other_staff(): void
    {
        $support = User::factory()->support()->create();

        $this->actingAs($support)
            ->post('/admin/users', [
                'name' => 'Another Support',
                'email' => 'another-support@example.com',
                'password' => 'password123',
                'role' => Role::Admin->value,
                'admin_role' => AdminRole::Support->value,
            ])
            ->assertSessionHasErrors('role');
    }

    public function test_support_staff_cannot_view_audit_logs(): void
    {
        $support = User::factory()->support()->create();

        $this->actingAs($support)
            ->get('/admin/audit-logs')
            ->assertForbidden();
    }

    public function test_support_staff_still_has_operational_access(): void
    {
        $support = User::factory()->support()->create();

        $this->actingAs($support)
            ->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users', false)
                ->where('canManageStaff', false)
                ->where('auth.user.capabilities.exports', false));

        $this->actingAs($support)->get('/admin/sessions')->assertOk();
        $this->actingAs($support)->get('/admin/reports')->assertOk();
        $this->actingAs($support)->get('/support')->assertOk();
    }

    public function test_support_staff_cannot_export_data(): void
    {
        $support = User::factory()->support()->create();

        $this->actingAs($support)
            ->get('/admin/exports?resource=sessions&format=csv')
            ->assertForbidden();
    }

    public function test_super_admin_auth_includes_export_capability(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.capabilities.exports', true));
    }

    public function test_super_admin_can_deactivate_support_staff(): void
    {
        $admin = User::factory()->admin()->create();
        $support = User::factory()->support()->create([
            'email' => 'support-deactivate@example.com',
        ]);

        $this->actingAs($admin)
            ->post('/admin/users/'.$support->id.'/deactivate')
            ->assertRedirect();

        $this->assertFalse($support->fresh()->is_active);
    }
}
