<?php

namespace Tests\Feature;

use App\Models\CmsPage;
use App\Models\User;
use Database\Seeders\CmsContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeHeroBannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'nmf.feature_phase' => 3,
            'nmf.public_site_enabled' => true,
        ]);
    }

    public function test_super_admin_can_view_hero_banners_page(): void
    {
        $this->seed(CmsContentSeeder::class);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/cms/hero-banners')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Cms/HeroBanners', false)
                ->where('desktop.src', '/images/home/live-online-tutoring-banner.webp')
                ->where('mobile.src', '/images/home/live-online-tutoring-banner-mobile.webp'));
    }

    public function test_super_admin_can_update_hero_banners(): void
    {
        Storage::fake('public');
        $this->seed(CmsContentSeeder::class);
        $admin = User::factory()->admin()->create();

        $desktop = $this->uploadedPng('desktop-banner.png');
        $mobile = $this->uploadedPng('mobile-banner.png');

        $this->actingAs($admin)
            ->post('/admin/cms/hero-banners', [
                'alt' => 'Updated hero alt text',
                'desktop_image' => $desktop,
                'mobile_image' => $mobile,
            ])
            ->assertRedirect(route('admin.cms.hero-banners.edit'));

        $blocks = CmsPage::query()->where('slug', 'home')->value('content_blocks');

        $this->assertSame('Updated hero alt text', $blocks['heroBackground']['alt'] ?? null);
        $this->assertSame('Updated hero alt text', $blocks['heroBackgroundMobile']['alt'] ?? null);
        $this->assertStringStartsWith('/storage/', $blocks['heroBackground']['src'] ?? '');
        $this->assertStringStartsWith('/storage/', $blocks['heroBackgroundMobile']['src'] ?? '');

        if ($this->webpConverterAvailable()) {
            $this->assertStringEndsWith('.webp', (string) ($blocks['heroBackground']['src'] ?? ''));
            $this->assertStringEndsWith('.webp', (string) ($blocks['heroBackgroundMobile']['src'] ?? ''));
        }

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home', false)
                ->where('cmsPage.content_blocks.heroBackground.alt', 'Updated hero alt text')
                ->where('cmsPage.content_blocks.heroBackgroundMobile.alt', 'Updated hero alt text')
                ->where('cmsPage.content_blocks.heroBackground.src', $blocks['heroBackground']['src'])
                ->where('cmsPage.content_blocks.heroBackgroundMobile.src', $blocks['heroBackgroundMobile']['src']));
    }

    public function test_super_admin_can_update_alt_without_replacing_images(): void
    {
        $this->seed(CmsContentSeeder::class);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/cms/hero-banners', [
                'alt' => 'Alt only update',
            ])
            ->assertRedirect(route('admin.cms.hero-banners.edit'));

        $blocks = CmsPage::query()->where('slug', 'home')->value('content_blocks');

        $this->assertSame('Alt only update', $blocks['heroBackground']['alt'] ?? null);
        $this->assertSame('/images/home/live-online-tutoring-banner.webp', $blocks['heroBackground']['src'] ?? null);
        $this->assertSame('/images/home/live-online-tutoring-banner-mobile.webp', $blocks['heroBackgroundMobile']['src'] ?? null);
    }

    public function test_support_staff_cannot_manage_hero_banners(): void
    {
        $this->seed(CmsContentSeeder::class);
        $support = User::factory()->support()->create();

        $this->actingAs($support)
            ->get('/admin/cms/hero-banners')
            ->assertForbidden();

        $this->actingAs($support)
            ->post('/admin/cms/hero-banners', [
                'alt' => 'Nope',
            ])
            ->assertForbidden();
    }

    protected function webpConverterAvailable(): bool
    {
        $hasGd = function_exists('imagewebp') && function_exists('imagecreatetruecolor');
        $hasCwebp = is_executable('/usr/bin/cwebp') || is_executable('/usr/local/bin/cwebp');

        return $hasGd || $hasCwebp;
    }

    /**
     * Build a real PNG upload without requiring PHP GD (fake()->image needs GD).
     */
    protected function uploadedPng(string $filename): UploadedFile
    {
        $source = base_path('tests/Fixtures/images/banner.png');
        $this->assertFileExists($source);

        $path = tempnam(sys_get_temp_dir(), 'nmf-png-');
        $this->assertNotFalse($path);
        $this->assertNotFalse(copy($source, $path));

        return new UploadedFile($path, $filename, 'image/png', null, true);
    }
}
