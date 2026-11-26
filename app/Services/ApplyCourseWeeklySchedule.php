<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseWeeklySchedule;
use App\Models\User;
use App\Notifications\CourseScheduleSetNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class ApplyCourseWeeklySchedule
{
    public function __construct(
        public CourseMeetLinkResolver $meetLinks,
        public CourseScheduleMaterializer $materializer,
        public AuditLogger $audit,
    ) {}

    /**
     * @param  array{
     *     time_slots?: list<array{day: string, start: string, end: string}>,
     *     days_of_week: list<string>,
     *     start_time: string,
     *     end_time: string,
     *     effective_from: string,
     *     effective_until?: string|null,
     *     is_active: bool,
     *     meet_link?: string|null
     * }  $data
     * @return array{
     *     schedule: CourseWeeklySchedule,
     *     created: int,
     *     cancelled: int,
     *     conflicts: list<string>,
     *     fingerprint_changed: bool
     * }
     */
    public function handle(Course $course, array $data, ?User $actor = null): array
    {
        $course->loadMissing('weeklySchedule');

        $wasActive = (bool) $course->weeklySchedule?->is_active;
        $previousFingerprint = $this->fingerprint($course->weeklySchedule);
        $isActive = (bool) ($data['is_active'] ?? false);

        $timeSlots = $data['time_slots'] ?? [];
        if ($timeSlots === [] && isset($data['days_of_week'])) {
            $timeSlots = collect($data['days_of_week'])
                ->map(fn ($day) => [
                    'day' => strtolower((string) $day),
                    'start' => substr((string) $data['start_time'], 0, 5),
                    'end' => substr((string) $data['end_time'], 0, 5),
                ])
                ->values()
                ->all();
        }

        $daysOfWeek = collect($timeSlots)->pluck('day')->map(fn ($day) => strtolower((string) $day))->unique()->values()->all();
        $firstStart = substr((string) ($timeSlots[0]['start'] ?? $data['start_time']), 0, 5);
        $firstEnd = substr((string) ($timeSlots[0]['end'] ?? $data['end_time']), 0, 5);

        if ($isActive) {
            $window = $this->meetingWindow(
                (string) $data['effective_from'],
                $firstStart,
                $firstEnd,
            );

            $this->meetLinks->ensureCourseFixedLink(
                $course,
                $data['meet_link'] ?? null,
                $course->title,
                $window['starts_at'],
                $window['ends_at'],
            );

            $this->materializer->propagateCourseMeetLink($course->fresh());
        } elseif (filled($data['meet_link'] ?? null)) {
            $this->meetLinks->syncCourseLock($course, true, $data['meet_link']);
            $this->materializer->propagateCourseMeetLink($course->fresh());
        }

        /** @var CourseWeeklySchedule $schedule */
        $schedule = CourseWeeklySchedule::query()->updateOrCreate(
            ['course_id' => $course->id],
            [
                'days_of_week' => $daysOfWeek,
                'time_slots' => $timeSlots,
                'start_time' => $firstStart,
                'end_time' => $firstEnd,
                'effective_from' => $data['effective_from'],
                'effective_until' => $data['effective_until'] ?? null,
                'is_active' => $isActive,
            ],
        );

        $schedule->refresh();
        $fingerprintChanged = $this->fingerprint($schedule) !== $previousFingerprint;
        $regenerate = $wasActive || $fingerprintChanged || ! $schedule->is_active;
        $result = $this->materializer->sync($schedule, regenerateFuture: $regenerate);

        if ($schedule->is_active && $fingerprintChanged) {
            $this->notifyParticipants($course->fresh(['teacher', 'students']), $schedule);
        }

        if ($actor) {
            $this->audit->log($actor, 'course.schedule.upserted', $course, [
                'days_of_week' => $schedule->days_of_week,
                'time_slots' => $schedule->normalizedTimeSlots(),
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
                'is_active' => $schedule->is_active,
                'created_sessions' => $result['created'],
                'cancelled_sessions' => $result['cancelled'],
            ]);
        }

        return [
            'schedule' => $schedule,
            'created' => $result['created'],
            'cancelled' => $result['cancelled'],
            'conflicts' => $result['conflicts'],
            'fingerprint_changed' => $fingerprintChanged,
        ];
    }

    /**
     * @return array{starts_at: Carbon, ends_at: Carbon}
     */
    protected function meetingWindow(string $effectiveFrom, string $startTime, string $endTime): array
    {
        $tz = config('app.timezone');
        $normalizedStart = strlen($startTime) === 5 ? $startTime.':00' : $startTime;
        $normalizedEnd = strlen($endTime) === 5 ? $endTime.':00' : $endTime;

        $startsAt = Carbon::parse($effectiveFrom.' '.$normalizedStart, $tz);
        $endsAt = Carbon::parse($effectiveFrom.' '.$normalizedEnd, $tz);

        // Overnight slots (e.g. 23:00–00:30) end on the next calendar day.
        if ($endsAt->lte($startsAt)) {
            $endsAt = $endsAt->copy()->addDay();
        }

        return [
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ];
    }

    protected function notifyParticipants(Course $course, CourseWeeklySchedule $schedule): void
    {
        $recipients = collect([$course->teacher])
            ->merge($course->students)
            ->filter()
            ->unique('id')
            ->values();

        if ($recipients->isEmpty()) {
            return;
        }

        $notification = new CourseScheduleSetNotification($course, $schedule);

        try {
            Notification::sendNow($recipients, $notification, ['database']);
        } catch (\Throwable $exception) {
            Log::error('Failed to notify participants of course schedule update.', [
                'course_id' => $course->id,
                'exception' => $exception->getMessage(),
            ]);
            report($exception);

            return;
        }

        $emailSettings = app(EmailNotificationSettings::class);
        $mailRecipients = $recipients
            ->filter(fn (User $user) => $emailSettings->scheduleMailAllowed('course_schedule_set', $user))
            ->values();

        if ($mailRecipients->isEmpty()) {
            return;
        }

        try {
            Notification::sendNow($mailRecipients, $notification, ['mail']);
        } catch (\Throwable $exception) {
            Log::error('Failed to email course schedule update.', [
                'course_id' => $course->id,
                'exception' => $exception->getMessage(),
            ]);
            report($exception);
        }
    }

    protected function fingerprint(?CourseWeeklySchedule $schedule): ?string
    {
        if (! $schedule) {
            return null;
        }

        $slotFingerprint = collect($schedule->normalizedTimeSlots())
            ->map(fn (array $slot) => $slot['day'].':'.$slot['start'].'-'.$slot['end'])
            ->implode(',');

        return implode('|', [
            $slotFingerprint,
            $schedule->effective_from?->toDateString(),
            $schedule->effective_until?->toDateString() ?? '',
            $schedule->is_active ? '1' : '0',
        ]);
    }
}
