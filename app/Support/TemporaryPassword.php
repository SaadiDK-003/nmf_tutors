<?php

namespace App\Support;

class TemporaryPassword
{
    /**
     * Ambiguous characters (0/O, 1/I/l) are excluded so WhatsApp/email copy stays readable.
     */
    private const UPPER = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const LOWER = 'abcdefghijkmnopqrstuvwxyz';

    private const DIGITS = '23456789';

    public static function generate(): string
    {
        return 'Nmf-'.self::randomFrom(self::UPPER, 4).self::randomFrom(self::LOWER, 4).self::randomFrom(self::DIGITS, 2);
    }

    private static function randomFrom(string $alphabet, int $length): string
    {
        $max = strlen($alphabet) - 1;
        $out = '';

        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }

        return $out;
    }
}
