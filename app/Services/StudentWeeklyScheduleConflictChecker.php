<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;
use App\Support\AvailabilityFormatter;
use App\Support\WeeklySlotTime;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StudentWeeklyScheduleConflictChecker
{
    /**
     * @param  list<int|string>  $studentIds
     * @param  list<array{day?: string, start?: string, end?: string}>  $proposedSlots
     * @return list<string>
     */
    public function conflictMessages(array $studentIds, array $proposedSlots, ?int $ignoreCourseId = null): array
    {
        $studentIds = array_values(array_unique(array_filter(array_map('intval', $studentIds))));
        $proposed = $this->normalizeSlots($proposedSlots);

        if ($studentIds === [] || $proposed === []) {
            return [];
        }

        $students = User::query()
            ->whereIn('id', $studentIds)
            ->with([
                'enrolledCourses' => function ($query) use ($ignoreCourseId): void {
                    $query->when(
                        $ignoreCourseId,
                        fn ($courses) => $courses->whereKeyNot($ignoreCourseId),
                    )->with('weeklySchedule');
                },
            ])
            ->get(['id', 'name']);

        $messages = [];

        foreach ($students as $student) {
            foreach ($student->enrolledCourses as $course) {
                $schedule = $course->weeklySchedule;

                if ($schedule === null || ! $schedule->is_active) {
                    continue;
                }

                $proposedList = array_values($proposed);

                foreach ($schedule->normalizedTimeSlots() as $existing) {
                    if (! WeeklySlotTime::slotsOverlap($proposedList, [$existing])) {
                        continue;
                    }

                    $messages[] = sprintf(
                        '%s already has “%s” on %s from %s to %s. Choose a different time window.',
                        $student->name,
                        $course->title,
                        $this->formatDay($existing['day']),
                        $this->formatTime($existing['start']),
                        $this->formatTime($existing['end']),
                    );
                }
            }
        }

        return array_values(array_unique($messages));
    }

    /**
     * @param  list<int|string>  $studentIds
     * @param  list<array{day?: string, start?: string, end?: string}>  $proposedSlots
     */
    public function applyToValidator(
        Validator $validator,
        array $studentIds,
        array $proposedSlots,
        ?int $ignoreCourseId = null,
        string $primaryKey = 'time_slots',
        ?string $secondaryKey = 'student_ids',
    ): void {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $messages = $this->conflictMessages($studentIds, $proposedSlots, $ignoreCourseId);

        if ($messages === []) {
            return;
        }

        foreach ($messages as $message) {
            $validator->errors()->add($primaryKey, $message);

            if ($secondaryKey !== null && $secondaryKey !== $primaryKey) {
                $validator->errors()->add($secondaryKey, $message);
            }
        }
    }

    /**
     * Active weekly slots for a course, or empty when none / inactive.
     *
     * @return list<array{day: string, start: string, end: string}>
     */
    public function activeSlotsForCourse(Course $course): array
    {
        $course->loadMissing('weeklySchedule');
        $schedule = $course->weeklySchedule;

        if ($schedule === null || ! $schedule->is_active) {
            return [];
        }

        return $schedule->normalizedTimeSlots();
    }

    public function timesOverlap(string $startA, string $endA, string $startB, string $endB): bool
    {
        return WeeklySlotTime::slotsOverlap(
            [['day' => 'mon', 'start' => $startA, 'end' => $endA]],
            [['day' => 'mon', 'start' => $startB, 'end' => $endB]],
        );
    }

    /**
     * @param  list<array{day?: string, start?: string, end?: string}>  $slots
     * @return array<string, array{day: string, start: string, end: string}>
     */
    protected function normalizeSlots(array $slots): array
    {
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

        return $byDay;
    }

    protected function formatDay(string $day): string
    {
        return match ($day) {
            'mon' => 'Mon',
            'tue' => 'Tue',
            'wed' => 'Wed',
            'thu' => 'Thu',
            'fri' => 'Fri',
            'sat' => 'Sat',
            'sun' => 'Sun',
            default => ucfirst($day),
        };
    }

    protected function formatTime(string $time): string
    {
        return Carbon::createFromFormat('H:i', $time)->format('g:i A');
    }
}
