<?php

namespace Tests\Feature;

use App\Models\AssistantArticle;
use App\Models\AssistantConversation;
use App\Models\User;
use App\Services\Assistant\PortalAssistantService;
use App\Services\PlatformSettingsService;
use Database\Seeders\AssistantArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PortalAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'nmf.assistant_enabled' => true,
            'services.gemini.api_key' => 'test-key',
            'services.gemini.model' => 'gemini-2.0-flash',
        ]);
    }

    public function test_guest_cannot_use_assistant_api(): void
    {
        $this->postJson('/assistant/conversations')->assertUnauthorized();
    }

    public function test_admin_cannot_use_assistant_api(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->postJson('/assistant/conversations')
            ->assertNotFound();
    }

    public function test_student_gets_assistant_enabled_on_dashboard_when_setting_on(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('assistant.enabled', true)
                ->where('assistant.role', 'student'));
    }

    public function test_guest_public_pages_do_not_enable_assistant(): void
    {
        config([
            'nmf.feature_phase' => 3,
            'nmf.public_site_enabled' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('assistant.enabled', false));
    }

    public function test_disabled_platform_setting_blocks_assistant_api(): void
    {
        app(PlatformSettingsService::class)->update([
            'site_name' => 'NMF Tutors',
            'assistant_enabled' => false,
        ]);

        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->postJson('/assistant/conversations')
            ->assertNotFound();

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('assistant.enabled', false));
    }

    public function test_env_hard_off_blocks_assistant_even_when_setting_on(): void
    {
        config(['nmf.assistant_enabled' => false]);

        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->postJson('/assistant/conversations')
            ->assertNotFound();
    }

    public function test_student_can_start_conversation_and_ask_with_knowledge(): void
    {
        AssistantArticle::factory()->create([
            'title' => 'Joining a live Google Meet class',
            'body' => 'Students join with the Join Meet button during the allowed join window.',
            'audience' => 'all',
            'is_active' => true,
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Use the Join Meet button when the class join window is open.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $student = User::factory()->student()->create();

        $create = $this->actingAs($student)
            ->postJson('/assistant/conversations')
            ->assertCreated()
            ->assertJsonStructure(['conversation' => ['uuid']]);

        $uuid = $create->json('conversation.uuid');

        $this->actingAs($student)
            ->postJson("/assistant/conversations/{$uuid}/messages", [
                'message' => 'How do I join my live class?',
            ])
            ->assertOk()
            ->assertJsonPath('message.role', 'assistant')
            ->assertJsonPath('used_fallback', false);

        $this->assertDatabaseCount('assistant_messages', 2);
    }

    public function test_assistant_falls_back_when_no_articles_match(): void
    {
        Http::fake();

        $student = User::factory()->student()->create();

        $create = $this->actingAs($student)
            ->postJson('/assistant/conversations')
            ->assertCreated();

        $uuid = $create->json('conversation.uuid');

        $this->actingAs($student)
            ->postJson("/assistant/conversations/{$uuid}/messages", [
                'message' => 'What is the meaning of life?',
            ])
            ->assertOk()
            ->assertJsonPath('used_fallback', true)
            ->assertJsonPath('message.content', PortalAssistantService::FALLBACK_MESSAGE);

        Http::assertNothingSent();
    }

    public function test_user_cannot_access_another_users_conversation(): void
    {
        $owner = User::factory()->student()->create();
        $other = User::factory()->student()->create();

        $conversation = AssistantConversation::query()->create([
            'user_id' => $owner->id,
            'role_context' => 'student',
        ]);

        $this->actingAs($other)
            ->getJson("/assistant/conversations/{$conversation->uuid}")
            ->assertForbidden();

        $this->actingAs($other)
            ->postJson("/assistant/conversations/{$conversation->uuid}/messages", [
                'message' => 'Hello there',
            ])
            ->assertForbidden();
    }

    public function test_clear_conversation_removes_messages(): void
    {
        $teacher = User::factory()->teacher()->create();

        $create = $this->actingAs($teacher)
            ->postJson('/assistant/conversations')
            ->assertCreated();

        $uuid = $create->json('conversation.uuid');

        AssistantArticle::factory()->create([
            'title' => 'Teacher availability',
            'body' => 'Teachers update availability from the Availability page.',
            'audience' => 'teacher',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Open Availability under Teaching.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($teacher)
            ->postJson("/assistant/conversations/{$uuid}/messages", [
                'message' => 'How do I manage availability?',
            ])
            ->assertOk();

        $this->actingAs($teacher)
            ->deleteJson("/assistant/conversations/{$uuid}")
            ->assertOk()
            ->assertJsonPath('messages', []);

        $this->assertDatabaseCount('assistant_messages', 0);
    }

    public function test_message_validation_requires_content(): void
    {
        $student = User::factory()->student()->create();

        $uuid = $this->actingAs($student)
            ->postJson('/assistant/conversations')
            ->json('conversation.uuid');

        $this->actingAs($student)
            ->postJson("/assistant/conversations/{$uuid}/messages", [
                'message' => 'a',
            ])
            ->assertUnprocessable();
    }

    public function test_without_gemini_key_returns_knowledge_based_reply(): void
    {
        config(['services.gemini.api_key' => '']);

        AssistantArticle::factory()->create([
            'title' => 'Joining a live Google Meet class',
            'body' => 'Students join with the Join Meet button during the allowed join window. Open Learning → Timetable, not Schedule.',
            'audience' => 'student',
            'is_active' => true,
        ]);

        $student = User::factory()->student()->create();
        $uuid = $this->actingAs($student)
            ->postJson('/assistant/conversations')
            ->json('conversation.uuid');

        $response = $this->actingAs($student)
            ->postJson("/assistant/conversations/{$uuid}/messages", [
                'message' => 'How do I join my live Meet class?',
            ])
            ->assertOk()
            ->assertJsonPath('used_fallback', false);

        $content = (string) $response->json('message.content');

        $this->assertStringContainsString('Based on the portal documentation:', $content);
        $this->assertStringContainsString('Join Meet button', $content);
        $this->assertStringContainsString('Timetable', $content);
    }

    public function test_seeded_join_live_class_article_uses_timetable_not_schedule_menu(): void
    {
        $this->seed(AssistantArticleSeeder::class);

        $article = AssistantArticle::query()
            ->where('slug', 'joining-live-class')
            ->firstOrFail();

        $this->assertStringContainsString('Learning → Timetable', $article->body);
        $this->assertStringContainsString('Join Meet', $article->body);
        $this->assertStringContainsString('Never tell students to open a page named Schedule', $article->body);

        $scheduleArticle = AssistantArticle::query()
            ->where('slug', 'student-schedule')
            ->firstOrFail();

        $this->assertStringContainsString('Learning → Timetable', $scheduleArticle->body);
        $this->assertStringContainsString('There is no sidebar item named Schedule', $scheduleArticle->body);
    }

    public function test_seeder_keeps_portal_articles_only(): void
    {
        $this->seed(AssistantArticleSeeder::class);

        $this->assertFalse(
            AssistantArticle::query()
                ->whereIn('slug', [
                    'student-registration',
                    'teacher-registration',
                    'finding-teachers',
                    'booking-demo-or-contact',
                ])
                ->exists()
        );
        $this->assertFalse(
            AssistantArticle::query()->where('audience', 'guest')->exists()
        );
        $this->assertTrue(
            AssistantArticle::query()->where('slug', 'joining-live-class')->exists()
        );
    }

    public function test_thanks_gets_polite_reply_without_fallback(): void
    {
        Http::fake();

        $student = User::factory()->student()->create();
        $uuid = $this->actingAs($student)
            ->postJson('/assistant/conversations')
            ->json('conversation.uuid');

        $this->actingAs($student)
            ->postJson("/assistant/conversations/{$uuid}/messages", [
                'message' => 'thanks',
            ])
            ->assertOk()
            ->assertJsonPath('used_fallback', false)
            ->assertJsonPath('follow_ups', [])
            ->assertJsonPath(
                'message.content',
                "You're welcome. Ask anytime if you need more help with the portal."
            );

        Http::assertNothingSent();
    }

    public function test_helpful_answer_can_include_related_follow_ups(): void
    {
        AssistantArticle::factory()->create([
            'title' => 'Joining a live Google Meet class',
            'body' => 'Students join with the Join Meet button from Dashboard Live classes or Learning Timetable.',
            'category' => 'classes',
            'audience' => 'student',
            'is_active' => true,
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Use Join Meet from Dashboard Live classes or Learning → Timetable.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $student = User::factory()->student()->create();
        $uuid = $this->actingAs($student)
            ->postJson('/assistant/conversations')
            ->json('conversation.uuid');

        $response = $this->actingAs($student)
            ->postJson("/assistant/conversations/{$uuid}/messages", [
                'message' => 'How do I join my live class?',
            ])
            ->assertOk()
            ->assertJsonPath('used_fallback', false);

        $followUps = $response->json('follow_ups');
        $this->assertIsArray($followUps);
        $this->assertNotEmpty($followUps);
        $this->assertContains('How do I request a makeup class?', $followUps);
        $this->assertNotContains('How do I join my live class?', $followUps);
    }
}
