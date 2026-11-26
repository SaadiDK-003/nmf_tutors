<?php

namespace App\Support;

class FeaturePhase
{
    public static function current(): int
    {
        return max(1, (int) config('nmf.feature_phase', 1));
    }

    public static function atLeast(int $phase): bool
    {
        return self::current() >= $phase;
    }

    public static function publicSiteAvailable(): bool
    {
        return self::atLeast(2) && (bool) config('nmf.public_site_enabled');
    }

    /**
     * @return array{phase: int, public_site: bool, phase2: bool, phase3: bool}
     */
    public static function payload(): array
    {
        return [
            'phase' => self::current(),
            'public_site' => self::publicSiteAvailable(),
            'phase2' => self::atLeast(2),
            'phase3' => self::atLeast(3),
        ];
    }
}
