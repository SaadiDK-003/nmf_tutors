<?php

namespace App\Support;

class MeetLink
{
    public static function isAllowed(?string $url): bool
    {
        if ($url === null || trim($url) === '') {
            return false;
        }

        $parts = parse_url(trim($url));

        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        return $scheme === 'https' && $host === 'meet.google.com';
    }

    /**
     * @return list<mixed>
     */
    public static function nullableRules(): array
    {
        return [
            'nullable',
            'string',
            'max:500',
            'regex:/^https:\/\/meet\.google\.com\/.+/i',
        ];
    }
}
