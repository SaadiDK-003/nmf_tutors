<?php

namespace Tests\Unit;

use App\Services\Assistant\GeminiProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class GeminiProviderTest extends TestCase
{
    public function test_generate_posts_to_gemini_and_returns_text(): void
    {
        config([
            'services.gemini.api_key' => 'test-key',
            'services.gemini.model' => 'gemini-flash-lite-latest',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => '  Open Timetable from the sidebar.  '],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $reply = app(GeminiProvider::class)->generate(
            'System prompt',
            [
                ['role' => 'user', 'content' => 'How do I open my timetable?'],
            ]
        );

        $this->assertSame('Open Timetable from the sidebar.', $reply);

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'gemini-flash-lite-latest:generateContent')
                && $request['contents'][0]['role'] === 'user'
                && $request['systemInstruction']['parts'][0]['text'] === 'System prompt';
        });
    }

    public function test_generate_requires_api_key(): void
    {
        config(['services.gemini.api_key' => '']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Gemini API key is not configured.');

        app(GeminiProvider::class)->generate('System', [
            ['role' => 'user', 'content' => 'Hi'],
        ]);
    }
}
