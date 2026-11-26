<?php

namespace Tests\Feature;

use App\Models\AssistantArticle;
use App\Models\User;
use Database\Seeders\AssistantArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAssistantArticleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_assistant_articles(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/assistant-articles')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AssistantArticles', false)
                ->has('articles')
                ->has('audiences'));

        $this->actingAs($admin)
            ->post('/admin/assistant-articles', [
                'title' => 'Join Meet window',
                'slug' => 'join-meet-window',
                'category' => 'classes',
                'audience' => 'student',
                'body' => 'Students can join a few minutes early until class ends.',
                'is_active' => true,
                'sort_order' => 3,
            ])
            ->assertRedirect(route('admin.assistant-articles.index'));

        $article = AssistantArticle::query()->where('slug', 'join-meet-window')->firstOrFail();

        $this->actingAs($admin)
            ->put("/admin/assistant-articles/{$article->id}", [
                'title' => 'Join Meet window updated',
                'slug' => 'join-meet-window',
                'category' => 'classes',
                'audience' => 'all',
                'body' => 'Updated body about the join window.',
                'is_active' => false,
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.assistant-articles.index'));

        $this->assertDatabaseHas('assistant_articles', [
            'id' => $article->id,
            'title' => 'Join Meet window updated',
            'audience' => 'all',
            'is_active' => 0,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/assistant-articles/{$article->id}")
            ->assertRedirect(route('admin.assistant-articles.index'));

        $this->assertDatabaseMissing('assistant_articles', ['id' => $article->id]);
    }

    public function test_teacher_cannot_manage_assistant_articles(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->get('/admin/assistant-articles')
            ->assertForbidden();
    }

    public function test_assistant_seeder_creates_articles(): void
    {
        $this->seed(AssistantArticleSeeder::class);

        $this->assertGreaterThanOrEqual(10, AssistantArticle::query()->count());
        $this->assertTrue(AssistantArticle::query()->where('slug', 'joining-live-class')->exists());
    }
}
