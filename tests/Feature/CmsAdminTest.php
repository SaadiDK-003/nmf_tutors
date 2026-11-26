<?php

namespace Tests\Feature;

use App\Models\CmsPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CmsAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_cms_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/cms/pages')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Cms/Pages', false));

        $this->actingAs($admin)
            ->post('/admin/cms/pages', [
                'title' => 'Support',
                'slug' => 'support',
                'body' => '<p>Help content</p>',
                'is_published' => '1',
                'show_in_nav' => '1',
                'sort_order' => 5,
            ])
            ->assertRedirect('/admin/cms/pages');

        $this->assertDatabaseHas('cms_pages', ['slug' => 'support', 'title' => 'Support']);

        $page = CmsPage::query()->where('slug', 'support')->firstOrFail();

        $this->actingAs($admin)
            ->put('/admin/cms/pages/'.$page->id, [
                'title' => 'Support Updated',
                'slug' => 'support',
                'body' => '<p>Updated</p>',
                'is_published' => '1',
                'show_in_nav' => '1',
                'sort_order' => 5,
            ])
            ->assertRedirect('/admin/cms/pages');

        $this->assertDatabaseHas('cms_pages', ['slug' => 'support', 'title' => 'Support Updated']);
    }

    public function test_support_staff_cannot_manage_cms_or_settings(): void
    {
        $support = User::factory()->support()->create();

        $this->actingAs($support)->get('/admin/cms/pages')->assertForbidden();
        $this->actingAs($support)->get('/admin/settings')->assertForbidden();
        $this->actingAs($support)->get('/admin/custom-fields')->assertForbidden();
        $this->actingAs($support)->get('/admin/audit-logs')->assertForbidden();

        $this->actingAs($support)
            ->get('/admin/cms/contacts')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Cms/Contacts', false));

        $this->actingAs($support)->get('/admin/users')->assertOk();
    }

    public function test_legacy_admin_with_null_admin_role_can_update_cms_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->forceFill(['admin_role' => null])->save();

        $page = CmsPage::query()->create([
            'title' => 'Policies',
            'slug' => 'policies-legacy',
            'body' => '<p>Original</p>',
            'is_published' => true,
            'show_in_nav' => true,
            'sort_order' => 50,
        ]);

        $this->actingAs($admin->fresh())
            ->put('/admin/cms/pages/'.$page->id, [
                'title' => 'Policies',
                'slug' => 'policies-legacy',
                'nav_label' => 'Policies',
                'excerpt' => 'Operational policies',
                'body' => '<p>Class schedules are set by administrators.</p>',
                'meta_title' => 'Policies',
                'meta_description' => 'Operational policies',
                'is_published' => '1',
                'sort_order' => 50,
            ])
            ->assertRedirect('/admin/cms/pages');

        $this->assertDatabaseHas('cms_pages', [
            'slug' => 'policies-legacy',
            'body' => '<p>Class schedules are set by administrators.</p>',
            'show_in_nav' => false,
        ]);
    }

    public function test_teacher_cannot_access_cms_admin(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)->get('/admin/cms/pages')->assertForbidden();
        $this->actingAs($teacher)->get('/admin/cms/contacts')->assertForbidden();
    }

    public function test_cms_page_body_strips_script_tags(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/cms/pages', [
                'title' => 'Safe Page',
                'slug' => 'safe-page',
                'body' => '<script>alert(1)</script><p>Hello students</p>',
                'is_published' => '1',
                'show_in_nav' => '0',
                'sort_order' => 1,
            ])
            ->assertRedirect('/admin/cms/pages');

        $page = CmsPage::query()->where('slug', 'safe-page')->firstOrFail();

        $this->assertStringNotContainsString('<script', strtolower($page->body ?? ''));
        $this->assertStringContainsString('Hello students', (string) $page->body);
    }
}
