<?php

namespace App\Support;

/**
 * Root-relative URLs for public media so assets keep working after APP_URL / domain changes.
 */
final class PublicMediaUrl
{
    public static function path(?string $url, string $fallback = ''): string
    {
        if ($url === null) {
            return $fallback;
        }

        $trimmed = trim($url);

        if ($trimmed === '') {
            return $fallback;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return $trimmed;
        }

        if (str_starts_with($trimmed, '//')) {
            $trimmed = 'https:'.$trimmed;
        }

        $parts = parse_url($trimmed);

        if ($parts === false || ! isset($parts['path'])) {
            return $fallback !== '' ? $fallback : $trimmed;
        }

        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return $parts['path'].$query;
    }

    public static function storage(string $path): string
    {
        return '/storage/'.ltrim($path, '/');
    }

    public static function asset(string $path): string
    {
        return '/'.ltrim($path, '/');
    }

    /**
     * Walk CMS / Inertia payloads and rewrite image `src` values to root-relative paths.
     */
    public static function localizeTree(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        foreach ($value as $key => $child) {
            if ($key === 'src' && is_string($child)) {
                $value[$key] = self::path($child, $child);
            } else {
                $value[$key] = self::localizeTree($child);
            }
        }

        return $value;
    }
}
