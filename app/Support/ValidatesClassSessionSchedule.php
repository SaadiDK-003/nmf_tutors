<?php

namespace App\Support;

use App\Models\ClassSession;
use App\Models\Course;
use App\Services\ClassSessionConflictChecker;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

trait ValidatesClassSessionSchedule
{
    protected function validateScheduleWindow(Validator $validator, ?ClassSession $existing = null): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $startsAt = Carbon::parse($this->input('starts_at'));
        $endsAt = Carbon::parse($this->input('ends_at'));
        $minMinutes = (int) config('nmf.min_class_duration_minutes', 30);

        $startUnchanged = $existing?->starts_at
            && abs($existing->starts_at->diffInSeconds($startsAt)) < 60;

        $endUnchanged = $existing?->ends_at
            && abs($existing->ends_at->diffInSeconds($endsAt)) < 60;

        if (! $startUnchanged && $startsAt->isPast()) {
            $validator->errors()->add('starts_at', 'You cannot set a class start time in the past.');
        }

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            $validator->errors()->add('ends_at', 'End time must be after the start time.');
        } elseif ($endsAt->lt($startsAt->copy()->addMinutes($minMinutes))) {
            $validator->errors()->add(
                'ends_at',
                "Classes must last at least {$minMinutes} minutes.",
            );
        }

        if ($existing && $startUnchanged && $endUnchanged) {
            return;
        }

        $courseId = $this->filled('course_id')
            ? $this->integer('course_id')
            : $existing?->course_id;

        if (! $courseId) {
            return;
        }

        $course = Course::query()->find($courseId);
        if (! $course) {
            return;
        }

        $teacherId = $existing?->teacher_id ?? $course->teacher_id;
        if (! $teacherId) {
            return;
        }

        $checker = app(ClassSessionConflictChecker::class);

        $messages = $checker->conflictMessages(
            teacherId: $teacherId,
            startsAt: $startsAt,
            endsAt: $endsAt,
            courseId: $courseId,
            ignoreSessionId: $existing?->id,
        );

        foreach ($messages as $message) {
            $validator->errors()->add('starts_at', $message);
        }

        // Creating a makeup: block same course + same calendar day unless explicitly confirmed.
        if ($existing === null && ! $this->boolean('confirm_same_day_makeup')) {
            $sameDay = $checker->sameDayCourseSession($courseId, $startsAt);

            if ($sameDay) {
                $tz = config('app.timezone');
                $when = $sameDay->starts_at?->timezone($tz)->format('g:i A');
                $validator->errors()->add(
                    'confirm_same_day_makeup',
                    sprintf(
                        'This course already has a class on that day (ID %d at %s). Cancel or edit that one, or tick “Add another class the same day” if this makeup is intentional.',
                        $sameDay->id,
                        $when ?? '—',
                    ),
                );
            }
        }
    }
}
