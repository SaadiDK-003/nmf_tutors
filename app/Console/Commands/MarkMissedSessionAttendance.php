<?php

namespace App\Console\Commands;

use App\Services\SessionAttendanceTracker;
use Illuminate\Console\Command;

class MarkMissedSessionAttendance extends Command
{
    protected $signature = 'nmf:mark-missed-attendance {--hours=48 : Only consider classes that ended within this many hours}';

    protected $description = 'Auto-mark students absent when a class has ended and they never joined Meet via the portal';

    public function handle(SessionAttendanceTracker $tracker): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $result = $tracker->markMissedAfterEnded(lookbackHours: $hours);

        $this->info(sprintf(
            'Checked %d ended session(s); auto-marked %d absent.',
            $result['sessions'],
            $result['marked_absent'],
        ));

        return self::SUCCESS;
    }
}
