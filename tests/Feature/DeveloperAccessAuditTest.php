<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Runtime-style access matrix for developer portal vs Super Admin settings.
 */
class DeveloperAccessAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('nmf.developer_portal_emails', ['dev.saadahmad@gmail.com']);
    }

    public function test_access_matrix_for_admin_developer_and_teacher(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@nmf.test']);
        $developer = User::factory()->developer()->create([
            'email' => 'dev.saadahmad@gmail.com',
            'is_active' => true,
        ]);
        $teacher = User::factory()->teacher()->create([
            'email' => 'saad@devteampro.com',
            'is_active' => true,
        ]);

        // Super Admin: settings yes, developer portal no, system health without environment.
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->get('/admin/email-notifications')->assertOk();
        $this->actingAs($admin)->get('/admin/developer')->assertForbidden();
        $this->actingAs($admin)
            ->get('/admin/system-health')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->missing('report.environment'));

        // Developer: portal yes, classic settings routes no (admin-only).
        $this->actingAs($developer)->get('/admin/developer')->assertOk();
        $this->actingAs($developer)->get('/dashboard')->assertRedirect(route('admin.developer.show'));
        $this->actingAs($developer)->get('/admin/settings')->assertForbidden();
        $this->actingAs($developer)->get('/admin/email-notifications')->assertForbidden();
        $this->actingAs($developer)->get('/admin/system-health')->assertForbidden();

        // Allowlisted teacher still blocked without developer role.
        $this->actingAs($teacher)->get('/admin/developer')->assertForbidden();
        $this->assertFalse($teacher->canAccessDeveloperPortal());
        $this->assertTrue($developer->canAccessDeveloperPortal());
        $this->assertFalse($admin->canAccessDeveloperPortal());
    }
}
