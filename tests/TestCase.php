<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function courseTimetablePayload(array $overrides = []): array
    {
        $payload = array_merge([
            'days_of_week' => ['mon', 'tue', 'wed'],
            'start_time' => '16:00',
            'end_time' => '18:00',
            'effective_from' => now()->toDateString(),
            'effective_until' => null,
            'is_active' => '1',
            'meet_link' => 'https://meet.google.com/fixed-room',
        ], $overrides);

        if (! array_key_exists('time_slots', $overrides)) {
            $start = substr((string) $payload['start_time'], 0, 5);
            $end = substr((string) $payload['end_time'], 0, 5);
            $days = is_array($payload['days_of_week'] ?? null) ? $payload['days_of_week'] : [];

            $payload['time_slots'] = array_values(array_map(
                fn ($day) => [
                    'day' => strtolower((string) $day),
                    'start' => $start,
                    'end' => $end,
                ],
                $days,
            ));
        }

        return $payload;
    }
}
