<?php

namespace App\Console\Commands;

use App\Models\ClassSession;
use App\Models\SessionAttendance;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class ShowMeetJoinsCommand extends Command
{
    protected $signature = 'meet:joins
                            {--limit=20 : How many recent joins to show}
                            {--live : Show currently live classes and join status}
                            {--watch : Refresh the table every 2 seconds}';

    protected $description = 'Show Meet join tracking in a table (recent joins, or live classes with --live)';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));

        if ($this->option('watch')) {
            while (true) {
                if (function_exists('pcntl_signal_dispatch')) {
                    pcntl_signal_dispatch();
                }

                $this->output->write("\033[2J\033[H");
                $this->render($limit);
                $this->line('Watching… Ctrl+C to stop');
                sleep(2);
            }
        }

        $this->render($limit);

        return self::SUCCESS;
    }

    private function render(int $limit): void
    {
        if ($this->option('live')) {
            $this->renderLiveTable();

            return;
        }

        $this->renderRecentTable($limit);
    }

    private function renderLiveTable(): void
    {
        $now = now();
        $sessions = ClassSession::query()
            ->with(['teacher:id,name', 'course:id,title'])
            ->where('status', '!=', 'cancelled')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->orderBy('starts_at')
            ->get();

        if ($sessions->isEmpty()) {
            $this->warn('No live classes right now.');

            return;
        }

        $sessionIds = $sessions->pluck('id');
        $studentJoins = SessionAttendance::query()
            ->whereIn('class_session_id', $sessionIds)
            ->whereNotNull('joined_at')
            ->selectRaw('class_session_id, count(*) as joined_count')
            ->groupBy('class_session_id')
            ->pluck('joined_count', 'class_session_id');

        $rows = $sessions->map(fn (ClassSession $session): array => [
            (string) $session->id,
            (string) ($session->title ?: '—'),
            (string) ($session->course?->title ?: '—'),
            (string) ($session->teacher?->name ?: '—'),
            $session->teacher_joined_at
                ? 'yes @ '.$session->teacher_joined_at->toDateTimeString()
                : 'NO',
            (string) ($studentJoins[$session->id] ?? 0),
            $session->starts_at?->format('H:i').'–'.$session->ends_at?->format('H:i'),
        ]);

        $this->table(
            ['Session', 'Title', 'Course', 'Teacher', 'Teacher joined', 'Students joined', 'Window'],
            $rows->all(),
        );
    }

    private function renderRecentTable(int $limit): void
    {
        $rows = $this->recentJoins($limit);

        if ($rows->isEmpty()) {
            $this->warn('No Meet joins recorded yet. Click Join Meet, then run this again.');

            return;
        }

        $this->table(
            ['Role', 'Session', 'Title', 'User ID', 'Name', 'Joined at'],
            $rows->all(),
        );
    }

    /**
     * @return Collection<int, list<string>>
     */
    private function recentJoins(int $limit): Collection
    {
        $teachers = ClassSession::query()
            ->with('teacher:id,name')
            ->whereNotNull('teacher_joined_at')
            ->orderByDesc('teacher_joined_at')
            ->limit($limit)
            ->get()
            ->map(fn (ClassSession $session): array => [
                'Teacher',
                (string) $session->id,
                (string) ($session->title ?: '—'),
                (string) $session->teacher_id,
                (string) ($session->teacher?->name ?: '—'),
                $session->teacher_joined_at?->toDateTimeString() ?? '—',
                $session->teacher_joined_at?->getTimestamp() ?? 0,
            ]);

        $students = SessionAttendance::query()
            ->with(['student:id,name', 'classSession:id,title'])
            ->whereNotNull('joined_at')
            ->orderByDesc('joined_at')
            ->limit($limit)
            ->get()
            ->map(fn (SessionAttendance $attendance): array => [
                'Student',
                (string) $attendance->class_session_id,
                (string) ($attendance->classSession?->title ?: '—'),
                (string) $attendance->student_id,
                (string) ($attendance->student?->name ?: '—'),
                $attendance->joined_at?->toDateTimeString() ?? '—',
                $attendance->joined_at?->getTimestamp() ?? 0,
            ]);

        return $teachers
            ->concat($students)
            ->sortByDesc(fn (array $row): int => $row[6])
            ->take($limit)
            ->values()
            ->map(fn (array $row): array => array_slice($row, 0, 6));
    }
}
