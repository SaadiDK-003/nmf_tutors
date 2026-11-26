<?php

namespace App\Enums;

enum SessionKind: string
{
    case Demo = 'demo';
    case Proper = 'proper';

    public function label(): string
    {
        return match ($this) {
            self::Demo => 'Demo class',
            self::Proper => 'Proper session',
        };
    }
}
