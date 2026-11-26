<?php

namespace Tests\Feature;

use App\Models\CmsPage;
use App\Models\User;
use App\Support\CmsFrontPageDefaults;
use Database\Seeders\CmsContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CmsFrontPageEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_editable_cms_pages_render_front_editor_layout(): void
    {
        $this->seed(CmsContentSeeder::class);

        $expectedLayouts = [
            'about' => 'about',
            'curriculum' => 'curriculum',
            'how-it-works' => 'steps',
            'policies' => 'policies',
            'privacy' => 'privacy',
            'terms' => 'terms',
        ];

        foreach ($expectedLayouts as $slug => $layout) {
            $this->get('/pages/'.$slug)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Public/EditableCmsPage', false)
                    ->where('cmsPage.slug', $slug)
                    ->where('cmsPage.content_blocks.layout', $layout)
                    ->has('cmsPage.content_blocks.heroTitle')
                    ->where('canEditCms', false));
        }
    }

    public function test_cms_admin_can_save_curriculum_page(): void
    {
        $this->seed(CmsContentSeeder::class);
        $admin = User::factory()->admin()->create();

        $blocks = CmsFrontPageDefaults::blocks('curriculum');
        $blocks['heroTitle']['text'] = 'Our Curriculum';

        $this->actingAs($admin)
            ->put('/admin/cms/front-pages/curriculum', [
                'content_blocks' => $blocks,
            ])
            ->assertRedirect('/pages/curriculum');

        $page = CmsPage::query()->where('slug', 'curriculum')->firstOrFail();
        $this->assertSame('Our Curriculum', $page->content_blocks['heroTitle']['text']);
        $this->assertSame('Our Curriculum', $page->title);
    }

    public function test_guest_cannot_save_front_page(): void
    {
        $this->seed(CmsContentSeeder::class);

        $this->put('/admin/cms/front-pages/privacy', [
            'content_blocks' => CmsFrontPageDefaults::blocks('privacy'),
        ])->assertRedirect('/login');
    }

    public function test_teacher_cannot_save_front_page(): void
    {
        $this->seed(CmsContentSeeder::class);
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->put('/admin/cms/front-pages/privacy', [
                'content_blocks' => CmsFrontPageDefaults::blocks('privacy'),
            ])
            ->assertForbidden();
    }

    public function test_cms_admin_can_upload_image_for_any_editable_slug(): void
    {
        Storage::fake('public');
        $this->seed(CmsContentSeeder::class);
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->postJson('/admin/cms/front-pages/policies/image', [
                'image' => UploadedFile::fake()->create('policy.jpg', 200, 'image/jpeg'),
                'slot' => 'storyImage',
            ]);

        $response->assertOk()->assertJsonStructure(['url', 'path', 'slot']);
        $this->assertStringStartsWith('/storage/', $response->json('url'));
        $this->assertStringNotContainsString('://', $response->json('url'));
        Storage::disk('public')->assertExists($response->json('path'));
    }

    public function test_unknown_slug_cannot_be_edited(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put('/admin/cms/front-pages/not-a-page', [
                'content_blocks' => CmsFrontPageDefaults::blocks('about'),
            ])
            ->assertSessionHasErrors('slug');
    }

    public function test_cms_admin_can_save_custom_column_sections(): void
    {
        $this->seed(CmsContentSeeder::class);
        $admin = User::factory()->admin()->create();

        $blocks = CmsFrontPageDefaults::blocks('about');
        $blocks['customSections'] = [
            [
                'id' => 'sec_test01',
                'type' => 'columns',
                'insertAfter' => 'story',
                'columns' => 2,
                'cells' => [
                    [
                        'id' => 'cell_a',
                        'elements' => [
                            [
                                'id' => 'el_h1',
                                'type' => 'heading',
                                'text' => 'Custom heading',
                                'style' => [
                                    'fontSize' => '1.875rem',
                                    'fontFamily' => 'Fraunces',
                                    'color' => '#0f172a',
                                    'textAlign' => 'center',
                                ],
                            ],
                        ],
                    ],
                    [
                        'id' => 'cell_b',
                        'elements' => [
                            [
                                'id' => 'el_p1',
                                'type' => 'paragraph',
                                'text' => 'Custom paragraph copy.',
                                'style' => [
                                    'fontSize' => '1.125rem',
                                    'fontFamily' => 'DM Sans',
                                    'color' => '#475569',
                                    'textAlign' => 'left',
                                ],
                            ],
                            [
                                'id' => 'el_img1',
                                'type' => 'image',
                                'src' => null,
                                'alt' => 'Custom image',
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this->actingAs($admin)
            ->put('/admin/cms/front-pages/about', [
                'content_blocks' => $blocks,
            ])
            ->assertRedirect('/pages/about');

        $page = CmsPage::query()->where('slug', 'about')->firstOrFail();
        $this->assertCount(1, $page->content_blocks['customSections']);
        $this->assertSame('Custom heading', $page->content_blocks['customSections'][0]['cells'][0]['elements'][0]['text']);
        $this->assertSame('center', $page->content_blocks['customSections'][0]['cells'][0]['elements'][0]['style']['textAlign']);
        $this->assertSame(2, $page->content_blocks['customSections'][0]['columns']);
    }

    public function test_custom_section_requires_matching_cell_count(): void
    {
        $this->seed(CmsContentSeeder::class);
        $admin = User::factory()->admin()->create();

        $blocks = CmsFrontPageDefaults::blocks('about');
        $blocks['customSections'] = [
            [
                'id' => 'sec_bad',
                'type' => 'columns',
                'insertAfter' => 'hero',
                'columns' => 3,
                'cells' => [
                    ['id' => 'cell_only', 'elements' => []],
                ],
            ],
        ];

        $this->actingAs($admin)
            ->from('/pages/about')
            ->put('/admin/cms/front-pages/about', [
                'content_blocks' => $blocks,
            ])
            ->assertRedirect('/pages/about')
            ->assertSessionHasErrors('content_blocks.customSections.0.cells');
    }
}
