<?php

namespace App\Console\Commands;

use App\Models\ClassSession;
use App\Models\User;
use App\Services\SessionAttendanceTracker;
use Illuminate\Console\Command;

class RecordMeetJoinCommand extends Command
{
    protected $signature = 'meet:record-join
                            {session? : Class session id}
                            {--live-teachers : Record teacher join for every class that is live now}
                            {--clear : Clear teacher_joined_at for the given session}
                            {--student= : Student user id (records student join instead of teacher)}';

    protected $description = 'Dev helper: record or clear a portal Meet join without logging in as that user';

    public function handle(SessionAttendanceTracker $tracker): int
    {
        if ($this->option('live-teachers')) {
            return $this->recordLiveTeachers($tracker);
        }

        $sessionId = $this->argument('session');
        if (blank($sessionId)) {
            $this->error('Pass a session id, or use --live-teachers.');

            return self::FAILURE;
        }

        $session = ClassSession::query()->with('teacher:id,name')->find($sessionId);
        if (! $session) {
            $this->error("Session {$sessionId} not found.");

            return self::FAILURE;
        }

        if ($this->option('clear')) {
            return $this->clearTeacher($session);
        }

        $studentId = $this->option('student');
        if (filled($studentId)) {
            return $this->recordStudent($tracker, $session, (int) $studentId);
        }

        return $this->recordTeacher($tracker, $session);
    }

    private function clearTeacher(ClassSession $session): int
    {
        $session->forceFill([
            'teacher_joined_at' => null,
        ])->save();

        $this->table(
            ['Session', 'Title', 'Teacher', 'Result', 'Joined at'],
            [[
                (string) $session->id,
                (string) ($session->title ?: '—'),
                (string) ($session->teacher?->name ?: $session->teacher_id),
                'cleared',
                '—',
            ]],
        );

        return self::SUCCESS;
    }

    private function recordLiveTeachers(SessionAttendanceTracker $tracker): int
    {
        $now = now();
        $sessions = ClassSession::query()
            ->with('teacher:id,name')
            ->where('status', '!=', 'cancelled')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->orderBy('starts_at')
            ->get();

        if ($sessions->isEmpty()) {
            $this->warn('No live classes right now.');

            return self::SUCCESS;
        }

        foreach ($sessions as $session) {
            $this->recordTeacher($tracker, $session);
        }

        return self::SUCCESS;
    }

    private function recordTeacher(SessionAttendanceTracker $tracker, ClassSession $session): int
    {
        $wasJoined = $session->teacher_joined_at !== null;
        $session = $tracker->recordTeacherMeetJoin($session);

        $this->table(
            ['Session', 'Title', 'Teacher', 'Result', 'Joined at'],
            [[
                (string) $session->id,
                (string) ($session->title ?: '—'),
                (string) ($session->teacher?->name ?: $session->teacher_id),
                $wasJoined ? 'already set' : 'recorded',
                $session->teacher_joined_at?->toDateTimeString() ?? '—',
            ]],
        );

        return self::SUCCESS;
    }

    private function recordStudent(SessionAttendanceTracker $tracker, ClassSession $session, int $studentId): int
    {
        $student = User::query()->find($studentId);
        if (! $student || ! $student->isStudent()) {
            $this->error("Student user {$studentId} not found.");

            return self::FAILURE;
        }

        $attendance = $tracker->recordStudentMeetJoin($session, $student);

        $this->table(
            ['Session', 'Title', 'Student', 'Joined at'],
            [[
                (string) $session->id,
                (string) ($session->title ?: '—'),
                (string) ($student->name ?: $student->id),
                $attendance->joined_at?->toDateTimeString() ?? '—',
            ]],
        );

        return self::SUCCESS;
    }
}
