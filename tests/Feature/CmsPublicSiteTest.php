<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\User;
use Database\Seeders\CmsContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CmsPublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_and_cms_pages_are_public(): void
    {
        $this->seed(CmsContentSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home', false)
                ->has('cmsPage')
                ->has('featuredPosts'));

        $this->get('/pages/about')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/EditableCmsPage', false)
                ->where('cmsPage.slug', 'about')
                ->has('cmsPage.content_blocks.heroTitle'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/pages/privacy')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/EditableCmsPage', false)
                ->where('cmsPage.slug', 'privacy')
                ->has('cmsPage.content_blocks.heroTitle')
                ->where('canEditCms', true)
                ->where('auth.user.id', $admin->id));

        $this->get('/faqs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Faqs', false)
                ->has('faqs'));

        $this->get('/blog')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Public/Blog/Index', false));

        $post = BlogPost::query()->where('slug', 'welcome-to-nmf-tutors')->firstOrFail();

        $this->get('/blog/'.$post->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Blog/Show', false)
                ->where('post.slug', $post->slug));
    }

    public function test_contact_form_stores_submission(): void
    {
        $this->post('/contact', [
            'name' => 'Parent',
            'email' => 'parent@example.com',
            'subject' => 'Enrollment',
            'message' => 'We would like to enroll our child.',
        ])->assertRedirect('/contact');

        $this->assertDatabaseHas('contact_submissions', [
            'email' => 'parent@example.com',
            'status' => 'new',
        ]);
    }

    public function test_draft_pages_and_posts_are_hidden(): void
    {
        CmsPage::factory()->draft()->create(['slug' => 'secret-page', 'title' => 'Secret']);
        BlogPost::factory()->create(['slug' => 'draft-post', 'status' => 'draft']);
        Faq::factory()->create(['is_published' => false, 'question' => 'Hidden?']);

        $this->get('/pages/secret-page')->assertNotFound();
        $this->get('/blog/draft-post')->assertNotFound();

        $this->get('/faqs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('faqs', fn ($faqs) => collect($faqs)->every(fn ($faq) => $faq['question'] !== 'Hidden?')));
    }
}
