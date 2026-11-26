<?php

namespace App\Support;

use App\Models\Course;
use App\Services\GoogleMeetService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CourseWeeklyScheduleRules
{
    /**
     * @return array<string, mixed>
     */
    public static function fieldRules(): array
    {
        return [
            'time_slots' => ['required', 'array', 'min:1'],
            'time_slots.*.day' => ['required', 'string', Rule::in(AvailabilityFormatter::DAY_ORDER)],
            'time_slots.*.start' => ['required', 'date_format:H:i'],
            'time_slots.*.end' => ['required', 'date_format:H:i'],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => ['required', 'string', Rule::in(AvailabilityFormatter::DAY_ORDER)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['required', 'boolean'],
            'meet_link' => MeetLink::nullableRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'time_slots.required' => 'Pick at least one weekday for the recurring timetable.',
            'time_slots.min' => 'Pick at least one weekday for the recurring timetable.',
            'days_of_week.required' => 'Pick at least one weekday for the recurring timetable.',
            'meet_link.regex' => 'Enter a valid Meet URL (https://meet.google.com/…).',
        ];
    }

    /**
     * @return array{
     *     time_slots: list<array{day: string, start: string, end: string}>,
     *     days_of_week: list<string>,
     *     start_time: string,
     *     end_time: string,
     *     is_active: bool,
     *     meet_link: ?string
     * }
     */
    public static function prepared(mixed $timeSlots, mixed $days, mixed $isActive, mixed $meetLink, mixed $startTime = null, mixed $endTime = null): array
    {
        $slots = self::normalizeTimeSlotsInput($timeSlots, $days, $startTime, $endTime);

        $orderedDays = [];
        foreach (AvailabilityFormatter::DAY_ORDER as $day) {
            foreach ($slots as $slot) {
                if ($slot['day'] === $day) {
                    $orderedDays[] = $day;
                    break;
                }
            }
        }

        $first = $slots[0] ?? ['start' => '16:00', 'end' => '18:00'];

        return [
            'time_slots' => $slots,
            'days_of_week' => $orderedDays,
            'start_time' => $first['start'],
            'end_time' => $first['end'],
            'is_active' => filter_var($isActive, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $isActive,
            'meet_link' => filled($meetLink) ? trim((string) $meetLink) : null,
        ];
    }

    /**
     * @return list<array{day: string, start: string, end: string}>
     */
    public static function normalizeTimeSlotsInput(mixed $timeSlots, mixed $days = [], mixed $startTime = null, mixed $endTime = null): array
    {
        if (is_string($timeSlots)) {
            $decoded = json_decode($timeSlots, true);
            $timeSlots = is_array($decoded) ? $decoded : [];
        }

        $byDay = [];

        if (is_array($timeSlots)) {
            foreach ($timeSlots as $slot) {
                if (! is_array($slot)) {
                    continue;
                }

                $day = strtolower((string) ($slot['day'] ?? ''));
                $start = substr((string) ($slot['start'] ?? ''), 0, 5);
                $end = substr((string) ($slot['end'] ?? ''), 0, 5);

                if (! in_array($day, AvailabilityFormatter::DAY_ORDER, true)) {
                    continue;
                }

                if (! preg_match('/^\d{2}:\d{2}$/', $start) || ! preg_match('/^\d{2}:\d{2}$/', $end)) {
                    continue;
                }

                $byDay[$day] = [
                    'day' => $day,
                    'start' => $start,
                    'end' => $end,
                ];
            }
        }

        if ($byDay === []) {
            if (is_string($days)) {
                $days = array_filter(array_map('trim', explode(',', $days)));
            }

            if (! is_array($days)) {
                $days = [];
            }

            $start = is_string($startTime) && preg_match('/^\d{2}:\d{2}/', $startTime)
                ? substr($startTime, 0, 5)
                : '16:00';
            $end = is_string($endTime) && preg_match('/^\d{2}:\d{2}/', $endTime)
                ? substr($endTime, 0, 5)
                : '18:00';

            foreach ($days as $day) {
                $day = strtolower((string) $day);
                if (! in_array($day, AvailabilityFormatter::DAY_ORDER, true)) {
                    continue;
                }

                $byDay[$day] = [
                    'day' => $day,
                    'start' => $start,
                    'end' => $end,
                ];
            }
        }

        $ordered = [];

        foreach (AvailabilityFormatter::DAY_ORDER as $day) {
            if (isset($byDay[$day])) {
                $ordered[] = $byDay[$day];
            }
        }

        return $ordered;
    }

    public static function applyAfter(Validator $validator, ?Course $course = null): void
    {
        $validator->after(function (Validator $validator) use ($course): void {
            $data = $validator->getData();
            $isActive = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if (! $isActive) {
                return;
            }

            $meetLink = $data['meet_link'] ?? null;
            if (blank($meetLink) && $course) {
                $meetLink = $course->default_meet_link;
            }

            $googleReady = app(GoogleMeetService::class)->isConfigured();
            $localDemoAllowed = app()->environment(['local', 'testing']);

            if (blank($meetLink) && ! $googleReady && ! $localDemoAllowed) {
                $validator->errors()->add(
                    'meet_link',
                    'An active weekly schedule needs Google Meet API credentials so the portal can auto-create a course room.',
                );
            }

            $minMinutes = (int) config('nmf.min_class_duration_minutes', 30);
            $maxMinutes = WeeklySlotTime::maxDurationMinutes();
            $slots = $data['time_slots'] ?? [];

            if (! is_array($slots)) {
                return;
            }

            $seenDays = [];

            foreach ($slots as $index => $slot) {
                if (! is_array($slot)) {
                    continue;
                }

                $day = strtolower((string) ($slot['day'] ?? ''));
                $start = (string) ($slot['start'] ?? '');
                $end = (string) ($slot['end'] ?? '');

                if ($day !== '' && isset($seenDays[$day])) {
                    $validator->errors()->add(
                        "time_slots.{$index}.day",
                        'Each weekday can only appear once.',
                    );
                }

                if ($day !== '') {
                    $seenDays[$day] = true;
                }

                if (! preg_match('/^\d{2}:\d{2}$/', $start) || ! preg_match('/^\d{2}:\d{2}$/', $end)) {
                    continue;
                }

                $duration = WeeklySlotTime::durationMinutes($start, $end);

                if ($duration === null) {
                    continue;
                }

                if ($duration === 0) {
                    $validator->errors()->add(
                        "time_slots.{$index}.end",
                        'End time must be after the start time.',
                    );
                } elseif ($duration < $minMinutes) {
                    $validator->errors()->add(
                        "time_slots.{$index}.end",
                        "Classes must run at least {$minMinutes} minutes.",
                    );
                } elseif ($duration > $maxMinutes) {
                    $hours = $maxMinutes / 60;
                    $hoursLabel = fmod($hours, 1.0) === 0.0
                        ? (string) (int) $hours
                        : rtrim(rtrim(number_format($hours, 1, '.', ''), '0'), '.');

                    $validator->errors()->add(
                        "time_slots.{$index}.end",
                        "Classes cannot run longer than {$hoursLabel} hours (including overnight). Check whether start and end are swapped.",
                    );
                }
            }
        });
    }
}
