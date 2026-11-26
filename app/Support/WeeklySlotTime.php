<?php

namespace App\Support;

class WeeklySlotTime
{
    /** Fallback when config is unavailable; prefer config('nmf.max_class_duration_minutes'). */
    public const MAX_DURATION_MINUTES = 180;

    public static function maxDurationMinutes(): int
    {
        return max(1, (int) config('nmf.max_class_duration_minutes', self::MAX_DURATION_MINUTES));
    }

    public static function toMinutes(string $time): ?int
    {
        if (! preg_match('/^\d{2}:\d{2}$/', $time)) {
            return null;
        }

        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return ($hours * 60) + $minutes;
    }

    public static function endsNextDay(string $start, string $end): bool
    {
        $startMinutes = self::toMinutes($start);
        $endMinutes = self::toMinutes($end);

        if ($startMinutes === null || $endMinutes === null) {
            return false;
        }

        return $endMinutes < $startMinutes;
    }

    public static function durationMinutes(string $start, string $end): ?int
    {
        $startMinutes = self::toMinutes($start);
        $endMinutes = self::toMinutes($end);

        if ($startMinutes === null || $endMinutes === null) {
            return null;
        }

        if ($endMinutes === $startMinutes) {
            return 0;
        }

        if ($endMinutes > $startMinutes) {
            return $endMinutes - $startMinutes;
        }

        return ((24 * 60) - $startMinutes) + $endMinutes;
    }

    public static function nextDay(string $day): string
    {
        $order = AvailabilityFormatter::DAY_ORDER;
        $index = array_search(strtolower($day), $order, true);

        if ($index === false) {
            return strtolower($day);
        }

        return $order[($index + 1) % count($order)];
    }

    /**
     * Expand a weekly slot into same-day clock intervals for conflict checks.
     * Overnight slots become [start→24:00] on the start day and [00:00→end] on the next weekday.
     *
     * @return list<array{day: string, start: string, end: string}>
     */
    public static function expandToDayIntervals(string $day, string $start, string $end): array
    {
        $day = strtolower($day);

        if (! self::endsNextDay($start, $end)) {
            return [[
                'day' => $day,
                'start' => $start,
                'end' => $end,
            ]];
        }

        return [
            [
                'day' => $day,
                'start' => $start,
                'end' => '24:00',
            ],
            [
                'day' => self::nextDay($day),
                'start' => '00:00',
                'end' => $end,
            ],
        ];
    }

    /**
     * @param  array{day: string, start: string, end: string}  $intervalA
     * @param  array{day: string, start: string, end: string}  $intervalB
     */
    public static function intervalsOverlap(array $intervalA, array $intervalB): bool
    {
        if (($intervalA['day'] ?? '') !== ($intervalB['day'] ?? '')) {
            return false;
        }

        return ($intervalA['start'] ?? '') < ($intervalB['end'] ?? '')
            && ($intervalA['end'] ?? '') > ($intervalB['start'] ?? '');
    }

    /**
     * @param  list<array{day: string, start: string, end: string}>  $slotsA
     * @param  list<array{day: string, start: string, end: string}>  $slotsB
     */
    public static function slotsOverlap(array $slotsA, array $slotsB): bool
    {
        $intervalsA = [];
        foreach ($slotsA as $slot) {
            foreach (self::expandToDayIntervals($slot['day'], $slot['start'], $slot['end']) as $interval) {
                $intervalsA[] = $interval;
            }
        }

        $intervalsB = [];
        foreach ($slotsB as $slot) {
            foreach (self::expandToDayIntervals($slot['day'], $slot['start'], $slot['end']) as $interval) {
                $intervalsB[] = $interval;
            }
        }

        foreach ($intervalsA as $intervalA) {
            foreach ($intervalsB as $intervalB) {
                if (self::intervalsOverlap($intervalA, $intervalB)) {
                    return true;
                }
            }
        }

        return false;
    }
}
