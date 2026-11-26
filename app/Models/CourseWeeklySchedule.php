<?php

namespace App\Models;

use App\Support\AvailabilityFormatter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseWeeklySchedule extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'course_id',
        'days_of_week',
        'time_slots',
        'start_time',
        'end_time',
        'effective_from',
        'effective_until',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days_of_week' => 'array',
            'time_slots' => 'array',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return list<array{day: string, start: string, end: string}>
     */
    public function normalizedTimeSlots(): array
    {
        $slots = $this->time_slots;

        if (! is_array($slots) || $slots === []) {
            $start = substr((string) $this->start_time, 0, 5);
            $end = substr((string) $this->end_time, 0, 5);

            return collect($this->days_of_week ?? [])
                ->map(fn ($day) => strtolower((string) $day))
                ->filter(fn (string $day) => in_array($day, AvailabilityFormatter::DAY_ORDER, true))
                ->unique()
                ->values()
                ->map(fn (string $day) => [
                    'day' => $day,
                    'start' => $start,
                    'end' => $end,
                ])
                ->all();
        }

        $byDay = [];

        foreach ($slots as $slot) {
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

        $ordered = [];

        foreach (AvailabilityFormatter::DAY_ORDER as $day) {
            if (isset($byDay[$day])) {
                $ordered[] = $byDay[$day];
            }
        }

        return $ordered;
    }

    /**
     * @return list<string>
     */
    public function normalizedDays(): array
    {
        $fromSlots = collect($this->normalizedTimeSlots())
            ->pluck('day')
            ->map(fn ($day) => strtolower((string) $day))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($fromSlots !== []) {
            return $fromSlots;
        }

        return collect($this->days_of_week ?? [])
            ->map(fn ($day) => strtolower((string) $day))
            ->filter(fn (string $day) => in_array($day, AvailabilityFormatter::DAY_ORDER, true))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array{start: string, end: string}|null
     */
    public function slotForDay(string $day): ?array
    {
        $day = strtolower($day);

        foreach ($this->normalizedTimeSlots() as $slot) {
            if ($slot['day'] === $day) {
                return [
                    'start' => $slot['start'],
                    'end' => $slot['end'],
                ];
            }
        }

        return null;
    }

    public function timeLabel(): string
    {
        $slots = $this->normalizedTimeSlots();

        if ($slots === []) {
            $start = substr((string) $this->start_time, 0, 5);
            $end = substr((string) $this->end_time, 0, 5);

            return $start.'–'.$end;
        }

        if (count($slots) === 1) {
            return $slots[0]['start'].'–'.$slots[0]['end'];
        }

        $uniqueWindows = collect($slots)
            ->map(fn (array $slot) => $slot['start'].'–'.$slot['end'])
            ->unique()
            ->values();

        if ($uniqueWindows->count() === 1) {
            return (string) $uniqueWindows->first();
        }

        return collect($slots)
            ->map(fn (array $slot) => strtoupper($slot['day']).' '.$slot['start'].'–'.$slot['end'])
            ->implode(' · ');
    }
}
