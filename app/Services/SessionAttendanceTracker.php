<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Notifications\ClassMissedNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SessionAttendanceTracker
{
    /**
     * Record that a student opened the portal Meet join link while the gate allows it.
     * Teacher/admin marks (marked_by) are never overwritten.
     */
    public function recordStudentMeetJoin(ClassSession $session, User $student): SessionAttendance
    {
        $attendance = SessionAttendance::query()->firstOrNew([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
        ]);

        if ($attendance->joined_at === null) {
            $attendance->joined_at = now();
        }

        if ($attendance->marked_by === null) {
            $attendance->status = 'present';
            if (blank($attendance->notes)) {
                $attendance->notes = 'Joined Meet via portal';
            }
        }

        $attendance->save();

        return $attendance;
    }

    /**
     * Record that the course teacher opened the portal Meet join link.
     * First join wins; admin overrides are left untouched.
     */
    public function recordTeacherMeetJoin(ClassSession $session): ClassSession
    {
        if ($session->teacher_joined_at === null) {
            $session->forceFill([
                'teacher_joined_at' => now(),
            ])->save();
        }

        return $session->refresh();
    }

    /**
     * After a class ends, mark enrolled students who never joined (and were not teacher-marked) as absent.
     *
     * @return array{sessions: int, marked_absent: int}
     */
    public function markMissedAfterEnded(?Carbon $now = null, int $lookbackHours = 48): array
    {
        $now ??= now();
        $since = $now->copy()->subHours(max(1, $lookbackHours));

        $sessions = ClassSession::query()
            ->with(['course.students:id'])
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $now)
            ->where('ends_at', '>=', $since)
            ->get();

        $marked = 0;

        foreach ($sessions as $session) {
            $marked += $this->markMissedForSession($session);
        }

        return [
            'sessions' => $sessions->count(),
            'marked_absent' => $marked,
        ];
    }

    public function markMissedForSession(ClassSession $session): int
    {
        if ($session->status === 'cancelled' || ! $session->ends_at || $session->ends_at->isFuture()) {
            return 0;
        }

        $session->loadMissing(['course.students']);
        /** @var Collection<int, User> $students */
        $students = $session->course?->students ?? collect();

        $existing = SessionAttendance::query()
            ->where('class_session_id', $session->id)
            ->get()
            ->keyBy('student_id');

        $newlyAbsent = [];
        $marked = 0;

        foreach ($students as $student) {
            $row = $existing->get($student->id);

            // Joined Meet via portal → not auto-absent.
            if ($row?->joined_at !== null) {
                continue;
            }

            // Teacher/admin already decided.
            if ($row?->marked_by !== null) {
                continue;
            }

            // Already absent (idempotent).
            if ($row?->status === 'absent') {
                continue;
            }

            $wasAbsent = $row?->status === 'absent';

            SessionAttendance::query()->updateOrCreate(
                [
                    'class_session_id' => $session->id,
                    'student_id' => $student->id,
                ],
                [
                    'status' => 'absent',
                    'notes' => 'Auto-marked absent: no Meet join recorded during the class window',
                    'marked_by' => null,
                ],
            );

            if (! $wasAbsent) {
                $newlyAbsent[] = $student->id;
            }
            $marked++;
        }

        if ($newlyAbsent !== []) {
            User::query()
                ->whereIn('id', array_unique($newlyAbsent))
                ->get()
                ->each(fn (User $student) => $student->notify(new ClassMissedNotification($session)));
        }

        // Ended classes must complete even when everyone joined (no absents to mark).
        if ($session->status === 'scheduled') {
            $session->update(['status' => 'completed']);
        }

        return $marked;
    }
}
