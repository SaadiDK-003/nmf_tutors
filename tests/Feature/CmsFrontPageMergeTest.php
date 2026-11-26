<?php

namespace Tests\Feature;

use App\Models\CmsPage;
use App\Support\CmsFrontPageDefaults;
use Database\Seeders\CmsContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CmsFrontPageMergeTest extends TestCase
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

    public function test_merge_ignores_null_list_fields_on_curriculum(): void
    {
        $defaults = CmsFrontPageDefaults::blocks('curriculum');
        $stored = $defaults;
        $stored['subjects'] = null;
        $stored['levels'] = null;
        $stored['introHeading'] = null;

        $merged = CmsFrontPageDefaults::merge('curriculum', $stored);

        $this->assertIsArray($merged['subjects']);
        $this->assertCount(4, $merged['subjects']);
        $this->assertIsArray($merged['levels']);
        $this->assertCount(3, $merged['levels']);
        $this->assertSame($defaults['introHeading']['text'], $merged['introHeading']['text']);
    }

    public function test_curriculum_page_renders_even_with_corrupt_stored_blocks(): void
    {
        $this->seed(CmsContentSeeder::class);

        $defaults = CmsFrontPageDefaults::blocks('curriculum');
        $corrupt = $defaults;
        $corrupt['subjects'] = null;
        $corrupt['levels'] = null;

        CmsPage::query()->where('slug', 'curriculum')->update([
            'content_blocks' => $corrupt,
        ]);

        $this->get('/pages/curriculum')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/EditableCmsPage', false)
                ->where('cmsPage.slug', 'curriculum')
                ->has('cmsPage.content_blocks.subjects', 4)
                ->has('cmsPage.content_blocks.levels', 3));
    }
}
