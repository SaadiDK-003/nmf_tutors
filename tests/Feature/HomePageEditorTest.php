<?php

namespace Tests\Feature;

use App\Models\CmsPage;
use App\Models\User;
use App\Support\CmsFrontPageDefaults;
use Database\Seeders\CmsContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomePageEditorTest extends TestCase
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

    public function test_home_renders_marketing_blocks_with_defaults(): void
    {
        $this->seed(CmsContentSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home', false)
                ->where('cmsPage.slug', 'home')
                ->where('cmsPage.content_blocks.layout', 'home')
                ->has('cmsPage.content_blocks.programmes', 4)
                ->has('cmsPage.content_blocks.founders', 3)
                ->has('cmsPage.content_blocks.teachers', 6)
                ->has('cmsPage.content_blocks.testimonialsHeading')
                ->where('cmsPage.content_blocks.heroBackground.src', '/images/home/live-online-tutoring-banner.webp')
                ->where('cmsPage.content_blocks.heroBackgroundMobile.src', '/images/home/live-online-tutoring-banner-mobile.webp')
                ->where('cmsPage.content_blocks.founders.0.name.text', 'Nida Butt')
                ->where('cmsPage.content_blocks.founders.1.name.text', 'Mohsin Zaki')
                ->where('cmsPage.content_blocks.founders.2.name.text', 'Muhammad Faizan')
                ->where('canEditCms', false));
    }

    public function test_super_admin_can_save_home_blocks(): void
    {
        $this->seed(CmsContentSeeder::class);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canEditCms', true));

        $blocks = CmsFrontPageDefaults::blocks('home');
        $blocks['heroTitle']['text'] = 'NMF Tutors homepage';
        $blocks['founders'][0]['name']['text'] = 'Nida Butt updated';
        $blocks['missionVisionHeading']['style']['textAlign'] = 'center';
        $blocks['missionVisionHeading']['style']['fontSize'] = '2rem';

        $this->actingAs($admin)
            ->put('/admin/cms/front-pages/home', [
                'content_blocks' => $blocks,
            ])
            ->assertRedirect(route('home'));

        $this->assertDatabaseHas('cms_pages', [
            'slug' => 'home',
            'title' => 'NMF Tutors homepage',
        ]);

        $stored = CmsPage::query()->where('slug', 'home')->value('content_blocks');
        $this->assertSame('Nida Butt updated', $stored['founders'][0]['name']['text'] ?? null);
        $this->assertSame('center', $stored['missionVisionHeading']['style']['textAlign'] ?? null);
        $this->assertSame('2rem', $stored['missionVisionHeading']['style']['fontSize'] ?? null);
        $this->assertCount(6, $stored['teachers'] ?? []);
        $this->assertCount(6, $stored['whyChoose'] ?? []);
    }

    public function test_super_admin_can_reorder_founders(): void
    {
        $this->seed(CmsContentSeeder::class);

        $admin = User::factory()->admin()->create();
        $blocks = CmsFrontPageDefaults::blocks('home');

        $this->assertSame('Nida Butt', $blocks['founders'][0]['name']['text'] ?? null);

        $founders = $blocks['founders'];
        $blocks['founders'] = [$founders[1], $founders[2], $founders[0]];

        $this->actingAs($admin)
            ->put('/admin/cms/front-pages/home', [
                'content_blocks' => $blocks,
            ])
            ->assertRedirect(route('home'));

        $stored = CmsPage::query()->where('slug', 'home')->value('content_blocks');

        $this->assertSame('Mohsin Zaki', $stored['founders'][0]['name']['text'] ?? null);
        $this->assertSame('Muhammad Faizan', $stored['founders'][1]['name']['text'] ?? null);
        $this->assertSame('Nida Butt', $stored['founders'][2]['name']['text'] ?? null);
    }

    public function test_support_staff_cannot_save_home_blocks(): void
    {
        $this->seed(CmsContentSeeder::class);

        $support = User::factory()->support()->create();
        $blocks = CmsFrontPageDefaults::blocks('home');

        $this->actingAs($support)
            ->put('/admin/cms/front-pages/home', [
                'content_blocks' => $blocks,
            ])
            ->assertForbidden();

        $this->actingAs($support)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canEditCms', false));
    }
}
