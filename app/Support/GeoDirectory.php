<?php

namespace App\Support;

class GeoDirectory
{
    /**
     * @var list<string>|null
     */
    private static ?array $countries = null;

    /**
     * @var array<string, list<string>>|null
     */
    private static ?array $citiesByCountry = null;

    /**
     * @var array{primary: array<string, string>, multi_zone: list<string>}|null
     */
    private static ?array $timezoneMap = null;

    /**
     * @var list<string>|null
     */
    private static ?array $timezoneIdentifiers = null;

    /**
     * @return array<string, list<string>>
     */
    private static function regionPrefixes(): array
    {
        return [
            'United States' => ['America'],
            'United States Minor Outlying Islands' => ['Pacific', 'America'],
            'Canada' => ['America'],
            'Australia' => ['Australia'],
            'Russia' => ['Europe', 'Asia'],
            'Brazil' => ['America'],
            'Mexico' => ['America'],
            'Indonesia' => ['Asia'],
            'Kazakhstan' => ['Asia'],
            'Chile' => ['America'],
            'Greenland' => ['America', 'Atlantic'],
            'Portugal' => ['Europe', 'Atlantic'],
            'Spain' => ['Europe', 'Atlantic'],
            'Micronesia' => ['Pacific'],
            'Democratic Republic of the Congo' => ['Africa'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function cityAliases(): array
    {
        return [
            'United States|New York City' => 'America/New_York',
            'United States|New York County' => 'America/New_York',
            'United States|Washington, D.C.' => 'America/New_York',
            'Canada|Toronto' => 'America/Toronto',
            'Canada|Vancouver' => 'America/Vancouver',
            'Australia|Sydney' => 'Australia/Sydney',
            'Australia|Melbourne' => 'Australia/Melbourne',
        ];
    }

    /**
     * @return list<string>
     */
    public static function countries(): array
    {
        if (self::$countries === null) {
            /** @var list<string> $countries */
            $countries = json_decode((string) file_get_contents(self::path('countries.json')), true, 512, JSON_THROW_ON_ERROR);
            self::$countries = $countries;
        }

        return self::$countries;
    }

    /**
     * @return list<string>
     */
    public static function citiesFor(string $country): array
    {
        return self::citiesByCountry()[$country] ?? [];
    }

    public static function isValidCountry(string $country): bool
    {
        return array_key_exists($country, self::citiesByCountry());
    }

    public static function isValidPair(string $country, string $city): bool
    {
        return in_array($city, self::citiesFor($country), true);
    }

    public static function isMultiZoneCountry(string $country): bool
    {
        return in_array($country, self::timezoneMap()['multi_zone'], true);
    }

    /**
     * Mapped primary IANA timezone when present (including multi-zone defaults).
     */
    public static function primaryTimezone(string $country): ?string
    {
        if ($country === '') {
            return null;
        }

        $iana = self::timezoneMap()['primary'][$country] ?? null;

        return is_string($iana) && $iana !== '' ? $iana : null;
    }

    public static function timezoneFromCity(string $country, string $city): ?string
    {
        $country = trim($country);
        $city = trim($city);

        if ($country === '' || $city === '') {
            return null;
        }

        $alias = self::cityAliases()[$country.'|'.$city] ?? null;
        if (is_string($alias) && self::isValidTimezone($alias)) {
            return $alias;
        }

        $slug = self::normalizeCitySlug($city);
        if ($slug === '') {
            return null;
        }

        $prefixes = self::regionPrefixes()[$country] ?? null;
        $candidates = [];

        foreach (self::timezoneIdentifiers() as $zone) {
            $cityPart = str_contains($zone, '/') ? substr($zone, (int) strrpos($zone, '/') + 1) : $zone;
            if ($cityPart !== $slug) {
                continue;
            }

            if (is_array($prefixes)) {
                $matchesPrefix = false;
                foreach ($prefixes as $prefix) {
                    if (str_starts_with($zone, $prefix.'/')) {
                        $matchesPrefix = true;
                        break;
                    }
                }
                if (! $matchesPrefix) {
                    continue;
                }
            }

            $candidates[] = $zone;
        }

        if ($candidates === []) {
            return null;
        }

        if (count($candidates) === 1) {
            return $candidates[0];
        }

        if (is_array($prefixes) && $prefixes !== []) {
            foreach ($candidates as $zone) {
                if (str_starts_with($zone, $prefixes[0].'/')) {
                    return $zone;
                }
            }
        }

        return $candidates[0];
    }

    /**
     * Resolve timezone: city match → country primary → client/browser hint.
     */
    public static function resolveTimezone(string $country, ?string $clientTimezone = null, ?string $city = null): ?string
    {
        $fromCity = self::timezoneFromCity($country, (string) $city);
        if ($fromCity !== null) {
            return $fromCity;
        }

        $primary = self::primaryTimezone($country);
        if ($primary !== null) {
            return $primary;
        }

        $client = is_string($clientTimezone) ? trim($clientTimezone) : '';
        if ($client !== '' && self::isValidTimezone($client)) {
            return $client;
        }

        return null;
    }

    public static function isValidTimezone(string $timezone): bool
    {
        return in_array($timezone, self::timezoneIdentifiers(), true);
    }

    private static function normalizeCitySlug(string $city): string
    {
        $normalized = $city;

        if (class_exists(\Normalizer::class)) {
            $kd = \Normalizer::normalize($city, \Normalizer::FORM_KD);
            if (is_string($kd)) {
                $normalized = $kd;
            }
        }

        $normalized = preg_replace('/\p{Mn}+/u', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/\s+(City|County)$/i', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/[^A-Za-z0-9]+/', '_', $normalized) ?? $normalized;

        return trim($normalized, '_');
    }

    /**
     * @return list<string>
     */
    private static function timezoneIdentifiers(): array
    {
        if (self::$timezoneIdentifiers === null) {
            self::$timezoneIdentifiers = timezone_identifiers_list();
        }

        return self::$timezoneIdentifiers;
    }

    /**
     * @return array{primary: array<string, string>, multi_zone: list<string>}
     */
    private static function timezoneMap(): array
    {
        if (self::$timezoneMap === null) {
            /** @var array{primary?: array<string, string>, multi_zone?: list<string>} $map */
            $map = json_decode((string) file_get_contents(self::path('country-timezones.json')), true, 512, JSON_THROW_ON_ERROR);
            self::$timezoneMap = [
                'primary' => is_array($map['primary'] ?? null) ? $map['primary'] : [],
                'multi_zone' => is_array($map['multi_zone'] ?? null) ? array_values($map['multi_zone']) : [],
            ];
        }

        return self::$timezoneMap;
    }

    /**
     * @return array<string, list<string>>
     */
    private static function citiesByCountry(): array
    {
        if (self::$citiesByCountry === null) {
            /** @var array<string, list<string>> $map */
            $map = json_decode((string) file_get_contents(self::path('cities-by-country.json')), true, 512, JSON_THROW_ON_ERROR);
            self::$citiesByCountry = $map;
        }

        return self::$citiesByCountry;
    }

    private static function path(string $filename): string
    {
        return resource_path('data/geo/'.$filename);
    }
}
