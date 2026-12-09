<?php

namespace App\Enums;

enum AssistantAudience: string
{
    case All = 'all';
    case Guest = 'guest';
    case Student = 'student';
    case Teacher = 'teacher';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Everyone',
            self::Guest => 'Guests',
            self::Student => 'Students',
            self::Teacher => 'Teachers',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Audiences used by the signed-in portal assistant (excludes public-site guests).
     *
     * @return list<string>
     */
    public static function portalValues(): array
    {
        return array_values(array_diff(self::values(), [self::Guest->value]));
    }
}
