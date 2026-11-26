<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\RegistrationCatalogService;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

class RepairTeacherApplicationNotificationBodiesCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'notifications:repair-teacher-application-bodies
                            {--dry-run : Show how many rows would change without writing}';

    /**
     * @var string
     */
    protected $description = 'Rewrite teacher_application alert bodies to use human-readable subject labels.';

    public function handle(RegistrationCatalogService $catalogs): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $updated = 0;
        $skipped = 0;

        DatabaseNotification::query()
            ->where('data->type', 'teacher_application')
            ->orderBy('id')
            ->chunkById(100, function (Collection $notifications) use ($catalogs, $dryRun, &$updated, &$skipped): void {
                $applicantIds = $notifications
                    ->map(fn (DatabaseNotification $notification) => $notification->data['applicant_id'] ?? null)
                    ->filter()
                    ->unique()
                    ->values();

                $applicants = User::query()
                    ->whereIn('id', $applicantIds)
                    ->get(['id', 'name', 'subjects', 'subjects_other'])
                    ->keyBy('id');

                foreach ($notifications as $notification) {
                    $data = $notification->data;
                    $applicantId = $data['applicant_id'] ?? null;
                    $applicant = $applicantId ? $applicants->get($applicantId) : null;

                    if (! $applicant) {
                        $skipped++;

                        continue;
                    }

                    $body = $catalogs->teacherApplicationAlertBody($applicant);

                    if (($data['body'] ?? null) === $body) {
                        $skipped++;

                        continue;
                    }

                    if (! $dryRun) {
                        $data['body'] = $body;
                        $notification->forceFill(['data' => $data])->save();
                    }

                    $updated++;
                }
            });

        $verb = $dryRun ? 'Would update' : 'Updated';
        $this->info("{$verb} {$updated} teacher_application notification body(ies). Skipped {$skipped}.");

        return self::SUCCESS;
    }
}
