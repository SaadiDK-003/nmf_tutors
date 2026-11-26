<?php

namespace App\Support;

use InvalidArgumentException;

class YouTubeUrl
{
    /**
     * Extract an 11-character YouTube video id from common URL shapes.
     */
    public static function id(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value) === 1) {
            return $value;
        }

        $parts = parse_url($value);
        if (! is_array($parts)) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        $query = [];
        if (! empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }

        if (str_contains($host, 'youtu.be')) {
            $id = ltrim($path, '/');
            $id = explode('/', $id)[0] ?? '';

            return self::validId($id);
        }

        if (str_contains($host, 'youtube.com') || str_contains($host, 'youtube-nocookie.com')) {
            if (isset($query['v'])) {
                return self::validId((string) $query['v']);
            }

            foreach (['/embed/', '/shorts/', '/live/', '/v/'] as $prefix) {
                if (str_starts_with($path, $prefix)) {
                    $id = substr($path, strlen($prefix));
                    $id = explode('/', $id)[0] ?? '';

                    return self::validId($id);
                }
            }
        }

        return null;
    }

    public static function canonicalWatchUrl(string $value): string
    {
        $id = self::id($value);
        if ($id === null) {
            throw new InvalidArgumentException('Invalid YouTube URL.');
        }

        return 'https://www.youtube.com/watch?v='.$id;
    }

    public static function embedUrl(string $value): string
    {
        $id = self::id($value);
        if ($id === null) {
            throw new InvalidArgumentException('Invalid YouTube URL.');
        }

        return 'https://www.youtube-nocookie.com/embed/'.$id;
    }

    public static function thumbnailUrl(string $value): ?string
    {
        $id = self::id($value);

        return $id === null ? null : 'https://img.youtube.com/vi/'.$id.'/hqdefault.jpg';
    }

    protected static function validId(string $id): ?string
    {
        $id = trim($id);

        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? $id : null;
    }
}
