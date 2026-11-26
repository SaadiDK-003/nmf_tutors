<?php

namespace Tests\Feature;

use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\CmsContentSeeder;
use Database\Seeders\TestimonialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VideoTestimonialTest extends TestCase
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

    public function test_home_shows_published_video_testimonials(): void
    {
        $this->seed(CmsContentSeeder::class);
        $this->seed(TestimonialSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home', false)
                ->has('videoTestimonials', 8)
                ->where('videoTestimonials.0.youtube_id', 'aIASiLBh9oo')
                ->where('videoTestimonials.0.embed_url', 'https://www.youtube-nocookie.com/embed/aIASiLBh9oo')
                ->where('videoTestimonials.0.name', 'Ayaan Bashir'));
    }

    public function test_hidden_testimonials_are_not_shown_on_home(): void
    {
        $this->seed(CmsContentSeeder::class);
        Testimonial::factory()->hidden()->create(['name' => 'Hidden Student']);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('videoTestimonials', 0));
    }

    public function test_super_admin_can_manage_testimonials(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/cms/testimonials')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Cms/Testimonials', false));

        $this->actingAs($admin)
            ->post('/admin/cms/testimonials', [
                'name' => 'Sara',
                'detail' => 'IGCSE student',
                'quote' => 'Classes are clear.',
                'youtube_url' => 'https://www.youtube.com/watch?v=aIASiLBh9oo',
                'sort_order' => 5,
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.cms.testimonials.index'));

        $this->assertDatabaseHas('testimonials', [
            'name' => 'Sara',
            'detail' => 'IGCSE student',
            'youtube_url' => 'https://www.youtube.com/watch?v=aIASiLBh9oo',
            'is_published' => true,
        ]);

        $row = Testimonial::query()->where('name', 'Sara')->firstOrFail();

        $this->actingAs($admin)
            ->put('/admin/cms/testimonials/'.$row->id, [
                'name' => 'Sara Ali',
                'detail' => 'IGCSE student',
                'quote' => 'Classes are clear.',
                'youtube_url' => 'https://youtu.be/62JFrW3txHw',
                'sort_order' => 5,
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.cms.testimonials.index'));

        $this->assertDatabaseHas('testimonials', [
            'name' => 'Sara Ali',
            'youtube_url' => 'https://www.youtube.com/watch?v=62JFrW3txHw',
        ]);

        $this->actingAs($admin)
            ->delete('/admin/cms/testimonials/'.$row->id)
            ->assertRedirect(route('admin.cms.testimonials.index'));

        $this->assertDatabaseMissing('testimonials', ['id' => $row->id]);
    }

    public function test_invalid_youtube_url_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/cms/testimonials', [
                'name' => 'Sara',
                'youtube_url' => 'https://example.com/not-youtube',
                'is_published' => '1',
            ])
            ->assertSessionHasErrors('youtube_url');
    }

    public function test_support_staff_cannot_manage_testimonials(): void
    {
        $support = User::factory()->support()->create();

        $this->actingAs($support)
            ->get('/admin/cms/testimonials')
            ->assertForbidden();
    }

    public function test_super_admin_can_reorder_testimonials(): void
    {
        $admin = User::factory()->admin()->create();
        $first = Testimonial::factory()->create(['name' => 'First', 'sort_order' => 10]);
        $second = Testimonial::factory()->create(['name' => 'Second', 'sort_order' => 20]);

        $this->actingAs($admin)
            ->post('/admin/cms/testimonials/reorder', [
                'ordered_ids' => [$second->id, $first->id],
            ])
            ->assertRedirect(route('admin.cms.testimonials.index'));

        $this->assertSame(10, $second->fresh()->sort_order);
        $this->assertSame(20, $first->fresh()->sort_order);
    }
}
