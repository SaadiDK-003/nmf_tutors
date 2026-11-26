<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PlatformSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_update_branding_settings(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings', false)
                ->where('settings.site_name', 'NMF Tutors'));

        $logo = UploadedFile::fake()->create('logo.png', 120, 'image/png');
        $favicon = UploadedFile::fake()->create('favicon.png', 20, 'image/png');

        $this->actingAs($admin)
            ->post('/admin/settings', [
                'site_name' => 'NMF Academy',
                'tagline' => 'Learn with clarity',
                'support_email' => 'help@nmf.test',
                'login_heading' => 'Hello again',
                'login_subheading' => 'Access your tutoring portal',
                'footer_text' => 'Secure learning portal',
                'logo' => $logo,
                'favicon' => $favicon,
            ])
            ->assertRedirect('/admin/settings');

        $brand = app(PlatformSettingsService::class)->brandPayload();

        $this->assertSame('NMF Academy', $brand['site_name']);
        $this->assertSame('help@nmf.test', $brand['support_email']);
        $this->assertTrue($brand['has_custom_logo']);
        $this->assertTrue($brand['has_custom_favicon']);
        $this->assertStringContainsString('/storage/', $brand['logo_url']);
    }

    public function test_non_admin_cannot_manage_settings(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->get('/admin/settings')
            ->assertForbidden();

        $this->actingAs($teacher)
            ->post('/admin/settings', [
                'site_name' => 'Hacked',
            ])
            ->assertForbidden();
    }

    public function test_brand_is_shared_on_login_page(): void
    {
        app(PlatformSettingsService::class)->update([
            'site_name' => 'NMF Live',
            'login_heading' => 'Portal sign in',
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login', false)
                ->where('brand.site_name', 'NMF Live')
                ->where('brand.login_heading', 'Portal sign in'));
    }

    public function test_stale_absolute_brand_urls_are_localized(): void
    {
        Cache::forever(PlatformSettingsService::CACHE_KEY, [
            'site_name' => 'NMF Tutors',
            'tagline' => null,
            'support_email' => null,
            'login_heading' => null,
            'login_subheading' => null,
            'footer_text' => null,
            'logo_url' => 'https://nmftutors.socionext.pk/logo.png',
            'favicon_url' => 'https://nmftutors.socionext.pk/favicon.png',
            'has_custom_logo' => false,
            'has_custom_favicon' => false,
        ]);

        $brand = app(PlatformSettingsService::class)->brandPayload();

        $this->assertSame('/logo.png', $brand['logo_url']);
        $this->assertSame('/favicon.png', $brand['favicon_url']);
        $this->assertFalse($brand['whatsapp_enabled']);
        $this->assertSame('right', $brand['whatsapp_position']);
    }

    public function test_admin_can_save_whatsapp_widget_settings_into_brand_payload(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/settings', [
                'site_name' => 'NMF Tutors',
                'whatsapp_enabled' => '1',
                'whatsapp_phone' => '+92 300 1234567',
                'whatsapp_position' => 'left',
                'whatsapp_hover_text' => 'Message us on WhatsApp',
                'whatsapp_default_message' => 'Hello, I want tutoring details.',
            ])
            ->assertRedirect('/admin/settings');

        $brand = app(PlatformSettingsService::class)->brandPayload();

        $this->assertTrue($brand['whatsapp_enabled']);
        $this->assertSame('+92 300 1234567', $brand['whatsapp_phone']);
        $this->assertSame('left', $brand['whatsapp_position']);
        $this->assertSame('Message us on WhatsApp', $brand['whatsapp_hover_text']);
        $this->assertSame('Hello, I want tutoring details.', $brand['whatsapp_default_message']);

        config([
            'nmf.feature_phase' => 3,
            'nmf.public_site_enabled' => true,
        ]);

        $this->get('/contact')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('brand.whatsapp_enabled', true)
                ->where('brand.whatsapp_position', 'left')
                ->where('brand.whatsapp_hover_text', 'Message us on WhatsApp')
                ->where('brand.whatsapp_default_message', 'Hello, I want tutoring details.'));
    }

    public function test_whatsapp_phone_is_required_when_enabled(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/settings', [
                'site_name' => 'NMF Tutors',
                'whatsapp_enabled' => '1',
                'whatsapp_phone' => '',
                'whatsapp_position' => 'right',
            ])
            ->assertSessionHasErrors('whatsapp_phone');
    }

    public function test_admin_can_toggle_assistant_enabled_in_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings', false)
                ->where('settings.assistant_enabled', true));

        $this->actingAs($admin)
            ->post('/admin/settings', [
                'site_name' => 'NMF Tutors',
                'meet_join_early_minutes' => 10,
                'assistant_enabled' => '0',
            ])
            ->assertRedirect('/admin/settings');

        $brand = app(PlatformSettingsService::class)->brandPayload();
        $this->assertFalse($brand['assistant_enabled']);

        $this->actingAs($admin)
            ->post('/admin/settings', [
                'site_name' => 'NMF Tutors',
                'meet_join_early_minutes' => 10,
                'assistant_enabled' => '1',
            ])
            ->assertRedirect('/admin/settings');

        $brand = app(PlatformSettingsService::class)->brandPayload();
        $this->assertTrue($brand['assistant_enabled']);
    }
}
