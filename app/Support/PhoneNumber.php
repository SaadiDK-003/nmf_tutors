<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Strip everything except digits for equality checks across formatting variants.
     */
    public static function normalizeDigits(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value);

        if (! is_string($digits) || $digits === '') {
            return null;
        }

        return $digits;
    }
}
