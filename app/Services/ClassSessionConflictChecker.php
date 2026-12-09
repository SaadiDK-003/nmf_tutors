<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\Course;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ClassSessionConflictChecker
{
    /**
     * @return list<string>
     */
    public function conflictMessages(
        int $teacherId,
        Carbon $startsAt,
        Carbon $endsAt,
        ?int $courseId = null,
        ?int $ignoreSessionId = null,
    ): array {
        $messages = [];

        $teacherClash = $this->overlappingQuery($startsAt, $endsAt, $ignoreSessionId)
            ->where('teacher_id', $teacherId)
            ->with('course:id,title')
            ->first();

        if ($teacherClash) {
            $messages[] = sprintf(
                'Teacher already has “%s” (%s) from %s to %s.',
                $teacherClash->title,
                $teacherClash->course?->title ?? 'course',
                $teacherClash->starts_at->timezone(config('app.timezone'))->format('g:i A'),
                $teacherClash->ends_at->timezone(config('app.timezone'))->format('g:i A'),
            );
        }

        if ($courseId) {
            $studentIds = Course::query()
                ->whereKey($courseId)
                ->first()
                ?->students()
                ->pluck('users.id')
                ->all() ?? [];

            if ($studentIds !== []) {
                $studentClash = $this->overlappingQuery($startsAt, $endsAt, $ignoreSessionId)
                    ->whereHas('course.students', fn ($q) => $q->whereIn('users.id', $studentIds))
                    ->with(['course:id,title'])
                    ->first();

                if ($studentClash) {
                    $messages[] = sprintf(
                        'A student on this course is already booked for “%s” (%s) at that time.',
                        $studentClash->title,
                        $studentClash->course?->title ?? 'course',
                    );
                }
            }
        }

        return $messages;
    }

    /**
     * First non-cancelled class for this course on the same calendar day (app timezone).
     * Used to stop accidental duplicate makeups that look like a second live class.
     */
    public function sameDayCourseSession(
        int $courseId,
        Carbon $startsAt,
        ?int $ignoreSessionId = null,
    ): ?ClassSession {
        $tz = config('app.timezone');
        $day = $startsAt->copy()->timezone($tz)->toDateString();
        $from = Carbon::parse($day, $tz)->startOfDay();
        $to = Carbon::parse($day, $tz)->endOfDay();

        return ClassSession::query()
            ->where('course_id', $courseId)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('starts_at', [$from, $to])
            ->when($ignoreSessionId, fn ($q) => $q->whereKeyNot($ignoreSessionId))
            ->orderBy('starts_at')
            ->first();
    }

    /**
     * @return Builder<ClassSession>
     */
    protected function overlappingQuery(Carbon $startsAt, Carbon $endsAt, ?int $ignoreSessionId)
    {
        return ClassSession::query()
            ->where('status', '!=', 'cancelled')
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->when($ignoreSessionId, fn ($q) => $q->whereKeyNot($ignoreSessionId));
    }
}
