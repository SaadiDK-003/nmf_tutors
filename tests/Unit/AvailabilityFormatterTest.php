<?php

namespace Tests\Unit;

use App\Support\AvailabilityFormatter;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AvailabilityFormatterTest extends TestCase
{
    public function test_it_groups_consecutive_days_with_the_same_time_range(): void
    {
        $formatted = AvailabilityFormatter::format([
            ['day' => 'mon', 'start' => '16:00', 'end' => '19:00'],
            ['day' => 'tue', 'start' => '16:00', 'end' => '19:00'],
            ['day' => 'wed', 'start' => '16:00', 'end' => '19:00'],
            ['day' => 'fri', 'start' => '09:00', 'end' => '12:00'],
        ]);

        $this->assertSame('Mon–Wed 4:00–7:00 PM; Fri 9:00 AM–12:00 PM', $formatted);
    }

    public function test_it_formats_two_non_consecutive_days_with_ampersand(): void
    {
        $formatted = AvailabilityFormatter::format([
            ['day' => 'mon', 'start' => '10:00', 'end' => '11:30'],
            ['day' => 'wed', 'start' => '10:00', 'end' => '11:30'],
        ]);

        $this->assertSame('Mon 10:00–11:30 AM; Wed 10:00–11:30 AM', $formatted);
    }

    public function test_it_accepts_json_strings(): void
    {
        $formatted = AvailabilityFormatter::format(json_encode([
            ['day' => 'sat', 'start' => '14:00', 'end' => '16:00'],
            ['day' => 'sun', 'start' => '14:00', 'end' => '16:00'],
        ]));

        $this->assertSame('Sat & Sun 2:00–4:00 PM', $formatted);
    }

    public function test_display_falls_back_to_legacy_free_text(): void
    {
        $this->assertSame('Weekday evenings', AvailabilityFormatter::display('Weekday evenings'));
        $this->assertSame(
            'Mon 4:00–7:00 PM',
            AvailabilityFormatter::display([
                ['day' => 'mon', 'start' => '16:00', 'end' => '19:00'],
            ]),
        );
    }

    public function test_covers_accepts_in_window_session(): void
    {
        $slots = [
            ['day' => 'mon', 'start' => '16:00', 'end' => '19:00'],
        ];

        $starts = Carbon::parse('next monday 16:30');
        $ends = Carbon::parse('next monday 17:30');

        $this->assertTrue(AvailabilityFormatter::covers($starts, $ends, $slots));
    }

    public function test_covers_rejects_wrong_day(): void
    {
        $slots = [
            ['day' => 'mon', 'start' => '16:00', 'end' => '19:00'],
        ];

        $starts = Carbon::parse('next tuesday 16:30');
        $ends = Carbon::parse('next tuesday 17:30');

        $this->assertFalse(AvailabilityFormatter::covers($starts, $ends, $slots));
    }

    public function test_covers_rejects_outside_times(): void
    {
        $slots = [
            ['day' => 'wed', 'start' => '16:00', 'end' => '19:00'],
        ];

        $starts = Carbon::parse('next wednesday 15:00');
        $ends = Carbon::parse('next wednesday 16:30');

        $this->assertFalse(AvailabilityFormatter::covers($starts, $ends, $slots));
    }

    public function test_covers_rejects_empty_and_legacy_text(): void
    {
        $starts = Carbon::parse('next monday 16:30');
        $ends = Carbon::parse('next monday 17:30');

        $this->assertFalse(AvailabilityFormatter::covers($starts, $ends, null));
        $this->assertFalse(AvailabilityFormatter::covers($starts, $ends, 'Evenings'));
        $this->assertFalse(AvailabilityFormatter::covers($starts, $ends, []));
    }
}
