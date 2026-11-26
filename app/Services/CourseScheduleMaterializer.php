<?php

namespace App\Services;

use App\Enums\SessionKind;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseWeeklySchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CourseScheduleMaterializer
{
    public function __construct(public ClassSessionConflictChecker $conflicts) {}

    /**
     * @return array{created: int, skipped_conflict: int, cancelled: int, conflicts: list<string>}
     */
    public function sync(CourseWeeklySchedule $schedule, bool $regenerateFuture = false): array
    {
        $schedule->loadMissing('course.students');

        $created = 0;
        $skippedConflict = 0;
        $cancelled = 0;
        $conflictMessages = [];

        DB::transaction(function () use ($schedule, $regenerateFuture, &$created, &$skippedConflict, &$cancelled, &$conflictMessages): void {
            if (! $schedule->is_active) {
                $cancelled += $this->cancelFutureGenerated($schedule);

                return;
            }

            if ($regenerateFuture) {
                $cancelled += $this->deleteFutureGeneratedForRegen($schedule);
            }

            $course = $schedule->course;
            if (! $course || blank($course->default_meet_link) || ! $course->reuse_meet_link) {
                return;
            }

            $tz = config('app.timezone');
            $today = Carbon::now($tz)->startOfDay();
            $from = Carbon::parse($schedule->effective_from->toDateString(), $tz)->startOfDay();
            if ($from->lt($today)) {
                $from = $today->copy();
            }

            $horizonWeeks = (int) config('nmf.course_schedule_horizon_weeks', 12);
            $until = $today->copy()->addWeeks($horizonWeeks)->endOfDay();

            if ($schedule->effective_until) {
                $effectiveUntil = Carbon::parse($schedule->effective_until->toDateString(), $tz)->endOfDay();
                if ($effectiveUntil->lt($until)) {
                    $until = $effectiveUntil;
                }
            }

            if ($from->gt($until)) {
                return;
            }

            $days = $schedule->normalizedDays();
            // Include cancelled + overrides so we never recreate an intentionally handled day.
            $existingDates = ClassSession::query()
                ->where('course_id', $course->id)
                ->whereNotNull('occurrence_date')
                ->pluck('occurrence_date')
                ->map(fn ($date) => Carbon::parse($date)->toDateString())
                ->flip()
                ->all();

            $cursor = $from->copy();
            while ($cursor->lte($until)) {
                $dayKey = strtolower($cursor->format('D'));

                if (! in_array($dayKey, $days, true)) {
                    $cursor->addDay();

                    continue;
                }

                $occurrenceDate = $cursor->toDateString();

                if (isset($existingDates[$occurrenceDate])) {
                    $cursor->addDay();

                    continue;
                }

                $slot = $schedule->slotForDay($dayKey);
                $startTime = $slot['start'] ?? substr((string) $schedule->start_time, 0, 5);
                $endTime = $slot['end'] ?? substr((string) $schedule->end_time, 0, 5);

                $startsAt = $this->combineDateAndTime($occurrenceDate, (string) $startTime, $tz);
                $endsAt = $this->combineDateAndTime($occurrenceDate, (string) $endTime, $tz);

                // Overnight slots (e.g. 23:00–00:30) end on the next calendar day.
                if ($endsAt->lte($startsAt)) {
                    $endsAt = $endsAt->copy()->addDay();
                }

                // Skip occurrences that already ended relative to now.
                if ($endsAt->lte(Carbon::now($tz))) {
                    $cursor->addDay();

                    continue;
                }

                $messages = $this->conflicts->conflictMessages(
                    (int) $course->teacher_id,
                    $startsAt,
                    $endsAt,
                    $course->id,
                );

                if ($messages !== []) {
                    $skippedConflict++;
                    foreach ($messages as $message) {
                        $conflictMessages[] = $occurrenceDate.': '.$message;
                    }
                    $cursor->addDay();

                    continue;
                }

                ClassSession::query()->create([
                    'course_id' => $course->id,
                    'teacher_id' => $course->teacher_id,
                    'title' => $course->title,
                    'notes' => null,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'meet_link' => $course->default_meet_link,
                    'meet_code' => null,
                    'google_event_id' => null,
                    'meet_is_demo' => false,
                    'status' => 'scheduled',
                    'session_kind' => SessionKind::Proper,
                    'source' => 'schedule',
                    'is_time_override' => false,
                    'occurrence_date' => $occurrenceDate,
                ]);

                $existingDates[$occurrenceDate] = true;
                $created++;
                $cursor->addDay();
            }
        });

        return [
            'created' => $created,
            'skipped_conflict' => $skippedConflict,
            'cancelled' => $cancelled,
            'conflicts' => array_values(array_unique($conflictMessages)),
        ];
    }

    /**
     * @return array{created: int, skipped_conflict: int, cancelled: int, conflicts: list<string>}
     */
    public function syncAll(): array
    {
        $totals = [
            'created' => 0,
            'skipped_conflict' => 0,
            'cancelled' => 0,
            'conflicts' => [],
        ];

        CourseWeeklySchedule::query()
            ->with('course')
            ->where('is_active', true)
            ->orderBy('id')
            ->each(function (CourseWeeklySchedule $schedule) use (&$totals): void {
                $result = $this->sync($schedule, regenerateFuture: false);
                $totals['created'] += $result['created'];
                $totals['skipped_conflict'] += $result['skipped_conflict'];
                $totals['cancelled'] += $result['cancelled'];
                $totals['conflicts'] = array_merge($totals['conflicts'], $result['conflicts']);
            });

        $totals['conflicts'] = array_values(array_unique($totals['conflicts']));

        return $totals;
    }

    public function propagateCourseMeetLink(Course $course): int
    {
        if (blank($course->default_meet_link) || ! $course->reuse_meet_link) {
            return 0;
        }

        return ClassSession::query()
            ->where('course_id', $course->id)
            ->where('status', 'scheduled')
            ->where('starts_at', '>', now())
            ->update([
                'meet_link' => $course->default_meet_link,
                'meet_code' => null,
                'meet_is_demo' => false,
            ]);
    }

    protected function cancelFutureGenerated(CourseWeeklySchedule $schedule): int
    {
        $tz = config('app.timezone');
        $now = Carbon::now($tz);

        return ClassSession::query()
            ->where('course_id', $schedule->course_id)
            ->where('source', 'schedule')
            ->where('is_time_override', false)
            ->where('status', 'scheduled')
            ->where('starts_at', '>', $now)
            ->update(['status' => 'cancelled']);
    }

    /**
     * Hard-delete replaceable future generated rows so a new pattern can recreate those dates.
     * Time overrides and manual sessions are kept.
     */
    protected function deleteFutureGeneratedForRegen(CourseWeeklySchedule $schedule): int
    {
        $tz = config('app.timezone');
        $now = Carbon::now($tz);

        return ClassSession::query()
            ->where('course_id', $schedule->course_id)
            ->where('source', 'schedule')
            ->where('is_time_override', false)
            ->where('starts_at', '>', $now)
            ->delete();
    }

    protected function combineDateAndTime(string $date, string $time, string $tz): Carbon
    {
        $normalizedTime = strlen($time) === 5 ? $time.':00' : $time;

        return Carbon::parse($date.' '.$normalizedTime, $tz);
    }
}
