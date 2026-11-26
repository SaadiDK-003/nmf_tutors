<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\Course;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class CourseMeetLinkRotator
{
    public function __construct(public GoogleMeetService $googleMeet) {}

    /**
     * Rotate course Meet rooms after classes end (portal gets a fresh OPEN link).
     *
     * @return array{rotated: int, skipped: int, failed: int}
     */
    public function rotateEndedSessions(bool $dryRun = false): array
    {
        $rotated = 0;
        $skipped = 0;
        $failed = 0;

        $candidates = $this->candidateSessions();

        /** @var Collection<int, ClassSession> $byCourse */
        $byCourse = $candidates->groupBy('course_id');

        foreach ($byCourse as $courseId => $sessions) {
            /** @var ClassSession $trigger */
            $trigger = $sessions->sortByDesc('ends_at')->first();
            $course = $trigger->course;

            if (! $course instanceof Course || blank($course->default_meet_link)) {
                $skipped++;

                continue;
            }

            if ($this->courseHasLiveSession((int) $courseId)) {
                $skipped++;

                continue;
            }

            if ((string) $course->default_meet_link !== (string) $trigger->meet_link) {
                $skipped++;

                continue;
            }

            if ($dryRun) {
                $rotated++;

                continue;
            }

            try {
                $this->rotateCourse($course, $trigger);
                $rotated++;
            } catch (\Throwable $exception) {
                $failed++;
                report($exception);
                Log::error('Meet link rotation failed.', [
                    'course_id' => $course->id,
                    'session_id' => $trigger->id,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return compact('rotated', 'skipped', 'failed');
    }

    /**
     * @return Collection<int, ClassSession>
     */
    protected function candidateSessions(): Collection
    {
        $now = now();

        return ClassSession::query()
            ->with(['course:id,title,default_meet_link,reuse_meet_link'])
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('meet_link')
            ->where('meet_link', '!=', '')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', $now)
            ->where('ends_at', '>=', $now->copy()->subDay())
            ->orderByDesc('ends_at')
            ->get();
    }

    protected function courseHasLiveSession(int $courseId): bool
    {
        $now = now();

        return ClassSession::query()
            ->where('course_id', $courseId)
            ->where('status', '!=', 'cancelled')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->exists();
    }

    protected function rotateCourse(Course $course, ClassSession $endedSession): void
    {
        $oldLink = (string) $course->default_meet_link;

        if ($oldLink !== '') {
            $this->googleMeet->restrictAccess($oldLink);
        }

        $meeting = $this->googleMeet->createMeeting(
            $course->title.' (rotated room)',
            now()->addDay()->setTime(10, 0),
            now()->addDay()->setTime(11, 0),
            'Auto-rotated Google Meet room after class #'.$endedSession->id.' ended.',
        );

        $course->forceFill([
            'default_meet_link' => $meeting['meet_link'],
            'reuse_meet_link' => true,
        ])->save();

        ClassSession::query()
            ->where('course_id', $course->id)
            ->where('status', '!=', 'cancelled')
            ->where(function ($query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->update([
                'meet_link' => $meeting['meet_link'],
                'meet_code' => $meeting['meet_code'],
                'google_event_id' => $meeting['google_event_id'],
                'meet_is_demo' => $meeting['meet_is_demo'],
            ]);
    }
}
