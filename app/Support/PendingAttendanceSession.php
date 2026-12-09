<?php

namespace App\Support;

use App\Models\ClassSession;
use App\Models\User;
use App\Services\SessionAttendanceTracker;
use Illuminate\Http\Request;

class PendingAttendanceSession
{
    public const SKIP_SESSION_KEY = 'attendance_prompt_skipped';

    /**
     * Auto-mark absents for this teacher's recently ended classes.
     * Runs whether or not the post-class prompt UI is enabled.
     */
    public function syncAutoAbsentForRequest(Request $request): void
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->isTeacher()) {
            return;
        }

        $sessions = ClassSession::query()
            ->with(['course.students:id'])
            ->where('teacher_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->where('ends_at', '>=', now()->subHours(48))
            ->whereHas('course.students')
            ->get();

        $tracker = app(SessionAttendanceTracker::class);
        foreach ($sessions as $session) {
            $tracker->markMissedForSession($session);
        }
    }

    /**
     * Post-class teacher confirmation prompt is disabled: student attendance is
     * Join Meet + auto-absent automation, with admin overrides in Progress only.
     *
     * @return null
     */
    public function forRequest(Request $request): ?array
    {
        return null;
    }

    /**
     * No in-progress check-at scheduling while the teacher confirmation prompt is retired.
     */
    public function checkAtForRequest(Request $request): ?string
    {
        return null;
    }

    public function skip(Request $request, int $sessionId): void
    {
        $skipped = collect($request->session()->get(self::SKIP_SESSION_KEY, []))
            ->map(fn ($id) => (int) $id)
            ->push($sessionId)
            ->unique()
            ->values()
            ->all();

        $request->session()->put(self::SKIP_SESSION_KEY, $skipped);
    }

    public function clearSkip(Request $request, int $sessionId): void
    {
        $skipped = collect($request->session()->get(self::SKIP_SESSION_KEY, []))
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === $sessionId)
            ->values()
            ->all();

        $request->session()->put(self::SKIP_SESSION_KEY, $skipped);
    }
}
