<?php

namespace App\Services;

use App\Models\Course;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class CourseMeetLinkResolver
{
    public function __construct(public GoogleMeetService $googleMeet) {}

    /**
     * Resolve the Meet room for a new session.
     *
     * Order: pasted URL → course locked default → Google Meet Spaces API (when configured).
     * Teacher create must not invent silent demo links when Google is unconfigured.
     *
     * @return array{meet_link: string, meet_code: ?string, google_event_id: ?string, meet_is_demo: bool}
     */
    public function resolveForCreate(
        Course $course,
        ?string $pastedMeetLink,
        string $title,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        ?string $notes = null,
        bool $allowDemoFallback = false,
    ): array {
        $pasted = filled($pastedMeetLink) ? trim((string) $pastedMeetLink) : null;

        if ($pasted !== null) {
            return [
                'meet_link' => $pasted,
                'meet_code' => null,
                'google_event_id' => null,
                'meet_is_demo' => false,
            ];
        }

        if ($course->reuse_meet_link && filled($course->default_meet_link)) {
            $link = (string) $course->default_meet_link;
            $this->googleMeet->ensureOpenAccess($link);

            return [
                'meet_link' => $link,
                'meet_code' => null,
                'google_event_id' => null,
                'meet_is_demo' => false,
            ];
        }

        if ($this->googleMeet->isConfigured()) {
            return $this->googleMeet->createMeeting($title, $startsAt, $endsAt, $notes);
        }

        if ($allowDemoFallback) {
            return $this->googleMeet->createMeeting($title, $startsAt, $endsAt, $notes);
        }

        throw ValidationException::withMessages([
            'meet_link' => 'Paste a real Google Meet link, or enable reuse from this course’s locked link.',
        ]);
    }

    /**
     * Ensure the course has a locked fixed Meet room for recurring classes.
     *
     * Order: pasted URL → existing locked default → Google Meet Spaces API (when configured).
     */
    public function ensureCourseFixedLink(
        Course $course,
        ?string $pastedMeetLink,
        string $title,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
    ): string {
        $pasted = filled($pastedMeetLink) ? trim((string) $pastedMeetLink) : null;

        if ($pasted !== null) {
            $this->syncCourseLock($course, true, $pasted);

            return $pasted;
        }

        if ($course->reuse_meet_link && filled($course->default_meet_link)) {
            $link = (string) $course->default_meet_link;
            $this->googleMeet->ensureOpenAccess($link);

            return $link;
        }

        if (filled($course->default_meet_link)) {
            $link = (string) $course->default_meet_link;
            $this->syncCourseLock($course, true, $link);
            $this->googleMeet->ensureOpenAccess($link);

            return $link;
        }

        if (! $this->googleMeet->isConfigured()) {
            if ($this->allowsLocalDemoMeet()) {
                $meeting = $this->googleMeet->createDemoMeeting();
                $this->syncCourseLock($course, true, $meeting['meet_link']);

                return $meeting['meet_link'];
            }

            throw ValidationException::withMessages([
                'meet_link' => 'Configure Google Meet API credentials so the portal can auto-create a course room.',
            ]);
        }

        try {
            $meeting = $this->googleMeet->createMeeting(
                $title.' (fixed room)',
                $startsAt,
                $endsAt,
                'Fixed Google Meet room for recurring '.$title.' classes.',
            );
        } catch (\Throwable $exception) {
            report($exception);

            if ($this->allowsLocalDemoMeet()) {
                // Credentials exist but API failed — do not call createMeeting again (it would retry Google).
                $meeting = $this->googleMeet->createDemoMeeting();
                $this->syncCourseLock($course, true, $meeting['meet_link']);

                return $meeting['meet_link'];
            }

            throw ValidationException::withMessages([
                'meet_link' => 'Could not auto-create a Google Meet room. Paste a Meet link, or check Google API credentials.',
            ]);
        }

        $this->syncCourseLock($course, true, $meeting['meet_link']);

        return $meeting['meet_link'];
    }

    /**
     * Demo Meet rooms are only for local/testing — never production.
     */
    public function allowsLocalDemoMeet(): bool
    {
        return app()->environment(['local', 'testing']);
    }

    public function syncCourseLock(Course $course, bool $reuseMeetLink, ?string $meetLink): void
    {
        if (! $reuseMeetLink || blank($meetLink)) {
            return;
        }

        $course->forceFill([
            'default_meet_link' => $meetLink,
            'reuse_meet_link' => true,
        ])->save();
    }
}
