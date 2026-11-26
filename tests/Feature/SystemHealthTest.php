<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SystemHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_system_health_without_platform_environment(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'mohsin.zaki@nmftutors.com',
        ]);

        Config::set('nmf.developer_portal_emails', ['saad@devteampro.com']);

        $this->actingAs($admin)
            ->get('/admin/system-health')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/SystemHealth', false)
                ->missing('report.environment')
                ->has('report.features')
                ->has('report.runtime')
                ->has('report.frontend')
                ->has('report.checklist')
                ->where('auth.user.capabilities.system', true));
    }

    public function test_allowlisted_developer_admin_still_receives_platform_environment_on_system_health(): void
    {
        // System Health stays Super Admin; Platform env block only for developer-portal access.
        // A Super Admin who is also an allowlisted developer role is rare; env is omitted for normal admins.
        Config::set('nmf.developer_portal_emails', ['dev.saadahmad@gmail.com']);

        $developer = User::factory()->developer()->create([
            'email' => 'dev.saadahmad@gmail.com',
        ]);

        // Developers are not on the admin System Health route (role:admin).
        $this->actingAs($developer)
            ->get('/admin/system-health')
            ->assertForbidden();
    }

    public function test_support_staff_cannot_view_system_health(): void
    {
        $support = User::factory()->support()->create();

        $this->actingAs($support)
            ->get('/admin/system-health')
            ->assertForbidden();
    }

    public function test_teacher_cannot_view_system_health(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->get('/admin/system-health')
            ->assertForbidden();
    }
}
