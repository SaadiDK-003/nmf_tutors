<?php

namespace App\Console\Commands;

use App\Services\CourseMeetLinkRotator;
use Illuminate\Console\Command;

class MeetRotateAfterClassCommand extends Command
{
    protected $signature = 'meet:rotate-after-class
                            {--dry-run : Show how many courses would rotate without calling Google or saving}';

    protected $description = 'After a class ends, restrict the old Meet room and attach a fresh OPEN link to the course';

    public function handle(CourseMeetLinkRotator $rotator): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $rotator->rotateEndedSessions($dryRun);

        $this->info(($dryRun ? '[dry-run] ' : '').sprintf(
            'Rotated: %d. Skipped: %d. Failed: %d.',
            $result['rotated'],
            $result['skipped'],
            $result['failed'],
        ));

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
