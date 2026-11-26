<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CmsFrontPageDefaults;
use Database\Seeders\CmsContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AboutPageEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_uses_shared_editable_cms_layout(): void
    {
        $this->seed(CmsContentSeeder::class);

        $this->get('/pages/about')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/EditableCmsPage', false)
                ->where('cmsPage.slug', 'about')
                ->has('cmsPage.content_blocks.heroTitle'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/pages/about')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canEditCms', true));

        $blocks = CmsFrontPageDefaults::blocks('about');
        $blocks['heroTitle']['text'] = 'Our story at NMF';

        $this->actingAs($admin)
            ->put('/admin/cms/front-pages/about', [
                'content_blocks' => $blocks,
            ])
            ->assertRedirect('/pages/about');
    }
}
