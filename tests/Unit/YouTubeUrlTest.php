<?php

namespace Tests\Unit;

use App\Support\YouTubeUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class YouTubeUrlTest extends TestCase
{
    #[DataProvider('urlProvider')]
    public function test_it_extracts_ids_from_common_youtube_urls(string $input, string $expectedId): void
    {
        $this->assertSame($expectedId, YouTubeUrl::id($input));
        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/'.$expectedId,
            YouTubeUrl::embedUrl($input),
        );
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function urlProvider(): array
    {
        return [
            'watch' => ['https://www.youtube.com/watch?v=jq5ggfyJ-Dc', 'jq5ggfyJ-Dc'],
            'short' => ['https://youtu.be/VKwl0Z6chn4', 'VKwl0Z6chn4'],
            'embed' => ['https://www.youtube.com/embed/jq5ggfyJ-Dc', 'jq5ggfyJ-Dc'],
            'shorts' => ['https://www.youtube.com/shorts/VKwl0Z6chn4', 'VKwl0Z6chn4'],
        ];
    }

    public function test_invalid_url_returns_null(): void
    {
        $this->assertNull(YouTubeUrl::id('https://example.com/watch?v=abc'));
    }
}
