<?php

namespace Tests\Feature;

use App\Models\HomeTeacher;
use Database\Seeders\CmsContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicHomeTeacherPageTest extends TestCase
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

    public function test_teachers_page_lists_published_home_teachers_only(): void
    {
        $this->seed(CmsContentSeeder::class);

        HomeTeacher::factory()->create([
            'name' => 'Visible Tutor',
            'subjects' => 'Math',
            'is_published' => true,
            'sort_order' => 10,
        ]);
        HomeTeacher::factory()->hidden()->create([
            'name' => 'Hidden Tutor',
            'subjects' => 'Science',
            'sort_order' => 20,
        ]);

        $this->get('/teachers')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Teachers/Index', false)
                ->has('teachers', 1)
                ->where('teachers.0.name.text', 'Visible Tutor'));
    }

    public function test_home_still_renders_with_mission_and_teachers_preview(): void
    {
        $this->seed(CmsContentSeeder::class);
        HomeTeacher::factory()->count(2)->create();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home', false)
                ->has('teamTeachers', 2)
                ->where('cmsPage.content_blocks.missionBody.text', fn ($text) => is_string($text) && $text !== ''));
    }
}
