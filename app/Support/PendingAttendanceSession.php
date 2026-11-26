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
     * Next ended class that still needs the teacher to confirm attendance.
     * Join/auto-absent rows (marked_by null) do not hide this prompt.
     *
     * @return array{
     *     id: int,
     *     title: string,
     *     ends_at: ?string,
     *     course: ?array{title: ?string},
     *     students: list<array{id: int, name: string, suggested_status: string, joined: bool, join_hint: string}>
     * }|null
     */
    public function forRequest(Request $request): ?array
    {
        if (! config('nmf.attendance_prompt_enabled')) {
            return null;
        }

        $user = $request->user();
        if (! $user instanceof User || ! $user->isTeacher()) {
            return null;
        }

        $skipped = collect($request->session()->get(self::SKIP_SESSION_KEY, []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->all();

        $session = ClassSession::query()
            ->with(['course:id,title', 'course.students:id,name', 'attendances'])
            ->where('teacher_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->where('ends_at', '<', now())
            ->where('ends_at', '>=', now()->subDay())
            ->whereHas('course.students')
            // Hide only after the teacher has submitted marks (marked_by set).
            ->whereDoesntHave('attendances', fn ($q) => $q->whereNotNull('marked_by'))
            ->when($skipped !== [], fn ($q) => $q->whereNotIn('id', $skipped))
            ->orderByDesc('ends_at')
            ->first();

        if (! $session) {
            return null;
        }

        // Sync auto-absent for anyone who never joined before the teacher sees the popup.
        app(SessionAttendanceTracker::class)->markMissedForSession($session);
        $session->load('attendances');

        $attendanceByStudent = $session->attendances->keyBy('student_id');

        $students = ($session->course?->students ?? collect())
            ->sortBy('name')
            ->values()
            ->map(function (User $student) use ($attendanceByStudent) {
                $row = $attendanceByStudent->get($student->id);
                $joined = $row?->joined_at !== null;
                $suggested = $joined ? 'present' : 'absent';

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'suggested_status' => $suggested,
                    'joined' => $joined,
                    'join_hint' => $joined
                        ? 'Joined Meet via portal'
                        : 'No Meet join recorded — suggested Absent',
                ];
            })
            ->all();

        if ($students === []) {
            return null;
        }

        return [
            'id' => $session->id,
            'title' => $session->title,
            'ends_at' => $session->ends_at?->toIso8601String(),
            'course' => $session->course ? ['title' => $session->course->title] : null,
            'students' => $students,
        ];
    }

    /**
     * Soonest ends_at for an in-progress class still awaiting teacher-confirmed attendance.
     */
    public function checkAtForRequest(Request $request): ?string
    {
        if (! config('nmf.attendance_prompt_enabled')) {
            return null;
        }

        $user = $request->user();
        if (! $user instanceof User || ! $user->isTeacher()) {
            return null;
        }

        $now = now();

        $session = ClassSession::query()
            ->where('teacher_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>', $now)
            ->whereHas('course.students')
            ->whereDoesntHave('attendances', fn ($q) => $q->whereNotNull('marked_by'))
            ->orderBy('ends_at')
            ->first(['id', 'ends_at']);

        return $session?->ends_at?->toIso8601String();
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
