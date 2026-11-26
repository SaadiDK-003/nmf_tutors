<?php

namespace App\Support;

use Carbon\CarbonInterface;

class AvailabilityFormatter
{
    /**
     * @var array<string, string>
     */
    public const DAY_LABELS = [
        'mon' => 'Mon',
        'tue' => 'Tue',
        'wed' => 'Wed',
        'thu' => 'Thu',
        'fri' => 'Fri',
        'sat' => 'Sat',
        'sun' => 'Sun',
    ];

    /**
     * @var list<string>
     */
    public const DAY_ORDER = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    /**
     * Group consecutive days that share the same time range.
     * Example: Mon/Tue/Wed 16:00–19:00 → "Mon–Wed 4:00–7:00 PM"
     *
     * @param  list<array{day?: string, start?: string, end?: string}>|string|null  $slots
     */
    public static function format(mixed $slots): string
    {
        $normalized = self::normalize($slots);

        if ($normalized === []) {
            return '';
        }

        $groups = [];
        $current = null;

        foreach ($normalized as $slot) {
            $key = $slot['start'].'|'.$slot['end'];

            if ($current === null) {
                $current = [
                    'days' => [$slot['day']],
                    'start' => $slot['start'],
                    'end' => $slot['end'],
                    'key' => $key,
                ];

                continue;
            }

            $lastDay = $current['days'][array_key_last($current['days'])];
            $lastIndex = array_search($lastDay, self::DAY_ORDER, true);
            $nextIndex = array_search($slot['day'], self::DAY_ORDER, true);
            $isConsecutive = is_int($lastIndex) && is_int($nextIndex) && $nextIndex === $lastIndex + 1;

            if ($current['key'] === $key && $isConsecutive) {
                $current['days'][] = $slot['day'];

                continue;
            }

            $groups[] = $current;
            $current = [
                'days' => [$slot['day']],
                'start' => $slot['start'],
                'end' => $slot['end'],
                'key' => $key,
            ];
        }

        if ($current !== null) {
            $groups[] = $current;
        }

        return implode('; ', array_map(function (array $group): string {
            $dayLabel = self::formatDaySpan($group['days']);
            $timeLabel = self::formatTimeRange($group['start'], $group['end']);

            return trim($dayLabel.' '.$timeLabel);
        }, $groups));
    }

    /**
     * Human-readable label: structured format, or legacy free-text when JSON slots are absent.
     *
     * @param  list<array{day?: string, start?: string, end?: string}>|string|null  $slots
     */
    public static function display(mixed $slots): string
    {
        $formatted = self::format($slots);

        if ($formatted !== '') {
            return $formatted;
        }

        if (is_string($slots) && $slots !== '') {
            $decoded = json_decode($slots, true);
            if (! is_array($decoded)) {
                return $slots;
            }
        }

        return '';
    }

    /**
     * Whether the session window falls inside a registered availability slot (same calendar day).
     *
     * @param  list<array{day?: string, start?: string, end?: string}>|string|null  $slots
     */
    public static function covers(CarbonInterface $startsAt, CarbonInterface $endsAt, mixed $slots): bool
    {
        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            return false;
        }

        if ($startsAt->toDateString() !== $endsAt->toDateString()) {
            return false;
        }

        $normalized = self::normalize($slots);

        if ($normalized === []) {
            return false;
        }

        $day = strtolower($startsAt->format('D'));

        if (! isset(self::DAY_LABELS[$day])) {
            return false;
        }

        $startClock = $startsAt->format('H:i');
        $endClock = $endsAt->format('H:i');

        foreach ($normalized as $slot) {
            if ($slot['day'] !== $day) {
                continue;
            }

            if ($startClock >= $slot['start'] && $endClock <= $slot['end']) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array{day?: string, start?: string, end?: string}>|string|null  $slots
     * @return list<array{day: string, start: string, end: string}>
     */
    public static function normalize(mixed $slots): array
    {
        if (is_string($slots) && $slots !== '') {
            $decoded = json_decode($slots, true);
            if (is_array($decoded)) {
                $slots = $decoded;
            } else {
                return [];
            }
        }

        if (! is_array($slots)) {
            return [];
        }

        $clean = [];

        foreach ($slots as $slot) {
            if (! is_array($slot)) {
                continue;
            }

            $day = strtolower((string) ($slot['day'] ?? ''));
            $start = (string) ($slot['start'] ?? '');
            $end = (string) ($slot['end'] ?? '');

            if (! isset(self::DAY_LABELS[$day]) || $start === '' || $end === '') {
                continue;
            }

            $clean[] = [
                'day' => $day,
                'start' => $start,
                'end' => $end,
            ];
        }

        usort($clean, function (array $a, array $b): int {
            return array_search($a['day'], self::DAY_ORDER, true) <=> array_search($b['day'], self::DAY_ORDER, true);
        });

        return $clean;
    }

    /**
     * @param  list<string>  $days
     */
    protected static function formatDaySpan(array $days): string
    {
        $labels = array_map(fn (string $day) => self::DAY_LABELS[$day], $days);

        if (count($labels) === 1) {
            return $labels[0];
        }

        if (count($labels) === 2) {
            return $labels[0].' & '.$labels[1];
        }

        return $labels[0].'–'.$labels[array_key_last($labels)];
    }

    protected static function formatTimeRange(string $start, string $end): string
    {
        $startParts = self::clockParts($start);
        $endParts = self::clockParts($end);

        if ($startParts['suffix'] === $endParts['suffix']) {
            return $startParts['clock'].'–'.$endParts['clock'].' '.$endParts['suffix'];
        }

        return $startParts['clock'].' '.$startParts['suffix'].'–'.$endParts['clock'].' '.$endParts['suffix'];
    }

    /**
     * @return array{clock: string, suffix: string}
     */
    protected static function clockParts(string $time): array
    {
        $parts = explode(':', $time);
        $hour = (int) ($parts[0] ?? 0);
        $minute = (int) ($parts[1] ?? 0);
        $suffix = $hour >= 12 ? 'PM' : 'AM';
        $hour12 = $hour % 12;
        if ($hour12 === 0) {
            $hour12 = 12;
        }

        $clock = $minute === 0
            ? $hour12.':00'
            : sprintf('%d:%02d', $hour12, $minute);

        return [
            'clock' => $clock,
            'suffix' => $suffix,
        ];
    }
}
