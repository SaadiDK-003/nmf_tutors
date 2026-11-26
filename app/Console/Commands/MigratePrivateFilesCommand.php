<?php

namespace App\Console\Commands;

use App\Enums\CustomFieldType;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CustomFieldValue;
use App\Models\LearningResource;
use App\Models\User;
use App\Support\PrivateFileStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class MigratePrivateFilesCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'nmf:migrate-private-files
                            {--dry-run : Report what would change without writing}';

    /**
     * @var string
     */
    protected $description = 'Move DB-referenced sensitive files from the public disk to private local storage.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $paths = $this->collectPaths();

        $counts = [
            'migrated' => 0,
            'already_private' => 0,
            'missing' => 0,
            'skipped' => 0,
        ];

        foreach ($paths as $path) {
            $result = PrivateFileStorage::migrateFromPublic($path, $dryRun);
            $counts[$result] = ($counts[$result] ?? 0) + 1;
        }

        if (! $dryRun) {
            PrivateFileStorage::ensurePrivateRootReadableByWebServer();
            $this->comment('Ensured private storage is readable by the web user ('.env('WEB_USER', 'www-data').').');
        }

        $this->info(($dryRun ? '[dry-run] ' : '').'Private file migration summary');
        $this->table(
            ['Result', 'Count'],
            collect($counts)->map(fn (int $count, string $result) => [$result, (string) $count])->values()->all(),
        );
        $this->line('Unique paths considered: '.$paths->count());

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, string>
     */
    protected function collectPaths(): Collection
    {
        $paths = collect();

        User::query()
            ->where(fn ($q) => $q->whereNotNull('cv_path')->orWhereNotNull('profile_photo_path'))
            ->orderBy('id')
            ->chunkById(200, function (Collection $users) use (&$paths): void {
                foreach ($users as $user) {
                    $paths->push($user->cv_path);
                    $paths->push($user->profile_photo_path);
                }
            });

        Assignment::query()
            ->whereNotNull('attachment_path')
            ->orderBy('id')
            ->chunkById(200, function (Collection $assignments) use (&$paths): void {
                foreach ($assignments as $assignment) {
                    $paths->push($assignment->attachment_path);
                }
            });

        AssignmentSubmission::query()
            ->whereNotNull('file_path')
            ->orderBy('id')
            ->chunkById(200, function (Collection $submissions) use (&$paths): void {
                foreach ($submissions as $submission) {
                    $paths->push($submission->file_path);
                }
            });

        LearningResource::query()
            ->whereNotNull('file_path')
            ->orderBy('id')
            ->chunkById(200, function (Collection $resources) use (&$paths): void {
                foreach ($resources as $resource) {
                    $paths->push($resource->file_path);
                }
            });

        CustomFieldValue::query()
            ->whereHas('field', fn ($q) => $q->where('type', CustomFieldType::File))
            ->whereNotNull('value')
            ->orderBy('id')
            ->chunkById(200, function (Collection $values) use (&$paths): void {
                foreach ($values as $value) {
                    $paths->push($value->value);
                }
            });

        return $paths
            ->filter(fn ($path) => is_string($path) && PrivateFileStorage::isMigratableRelativePath($path))
            ->unique()
            ->values();
    }
}
