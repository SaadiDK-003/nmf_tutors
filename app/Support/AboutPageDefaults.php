<?php

namespace App\Support;

/**
 * @deprecated Use CmsFrontPageDefaults instead. Kept for older call sites/tests.
 */
class AboutPageDefaults
{
    /**
     * @return array<string, mixed>
     */
    public static function blocks(): array
    {
        return CmsFrontPageDefaults::blocks('about');
    }

    /**
     * @param  array<string, mixed>|null  $stored
     * @return array<string, mixed>
     */
    public static function merge(?array $stored): array
    {
        return CmsFrontPageDefaults::merge('about', $stored);
    }
}
