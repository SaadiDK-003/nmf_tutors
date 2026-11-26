<?php

namespace App\Console\Commands;

use App\Services\CourseScheduleMaterializer;
use Illuminate\Console\Command;

class MaterializeCourseSchedulesCommand extends Command
{
    protected $signature = 'nmf:materialize-course-schedules';

    protected $description = 'Keep recurring course weekly schedules materialized 12 weeks ahead';

    public function handle(CourseScheduleMaterializer $materializer): int
    {
        $result = $materializer->syncAll();

        $this->info(sprintf(
            'Materialized schedules: created %d, cancelled %d, skipped conflicts %d.',
            $result['created'],
            $result['cancelled'],
            $result['skipped_conflict'],
        ));

        if ($result['conflicts'] !== []) {
            foreach (array_slice($result['conflicts'], 0, 20) as $conflict) {
                $this->warn($conflict);
            }
        }

        return self::SUCCESS;
    }
}
