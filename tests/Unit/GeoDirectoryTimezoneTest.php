<?php

namespace Tests\Unit;

use App\Support\GeoDirectory;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GeoDirectoryTimezoneTest extends TestCase
{
    #[Test]
    public function it_resolves_united_states_new_york_city_to_america_new_york(): void
    {
        $this->assertSame(
            'America/New_York',
            GeoDirectory::resolveTimezone('United States', 'Asia/Karachi', 'New York City'),
        );
    }

    #[Test]
    public function it_resolves_united_arab_emirates_to_asia_dubai(): void
    {
        $this->assertSame(
            'Asia/Dubai',
            GeoDirectory::resolveTimezone('United Arab Emirates', 'Asia/Karachi', 'Dubai'),
        );
    }

    #[Test]
    public function it_resolves_pakistan_to_asia_karachi(): void
    {
        $this->assertSame(
            'Asia/Karachi',
            GeoDirectory::resolveTimezone('Pakistan', 'America/New_York', 'Karachi'),
        );
    }

    #[Test]
    public function it_prefers_city_match_over_stale_client_timezone_for_multi_zone_countries(): void
    {
        $this->assertSame(
            'America/New_York',
            GeoDirectory::timezoneFromCity('United States', 'New York City'),
        );

        $this->assertSame(
            'America/New_York',
            GeoDirectory::resolveTimezone('United States', 'Asia/Karachi', 'New York City'),
        );
    }
}
