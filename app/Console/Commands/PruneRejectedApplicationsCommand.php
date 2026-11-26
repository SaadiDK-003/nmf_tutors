<?php

namespace App\Console\Commands;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PruneRejectedApplicationsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'nmf:prune-rejected-applications
                            {--dry-run : List eligible accounts without deleting them}';

    /**
     * @var string
     */
    protected $description = 'Hard-delete rejected student and teacher applications older than the retention window';

    public function handle(): int
    {
        $retentionHours = (int) config('nmf.rejected_application_retention_hours', 72);
        $cutoff = now()->subHours($retentionHours);
        $dryRun = (bool) $this->option('dry-run');

        $query = $this->eligibleQuery($cutoff);
        $eligibleCount = (clone $query)->count();

        if ($eligibleCount === 0) {
            $this->info("No rejected applications older than {$retentionHours} hours.");

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->warn("Dry run: {$eligibleCount} rejected application(s) would be deleted (cutoff {$cutoff->toDateTimeString()}).");
            (clone $query)
                ->orderBy('id')
                ->get(['id', 'name', 'email', 'role', 'registration_reviewed_at'])
                ->each(function (User $user): void {
                    $this->line(sprintf(
                        '#%d %s <%s> (%s) reviewed %s',
                        $user->id,
                        $user->name,
                        $user->email,
                        $user->role?->value ?? 'unknown',
                        $user->registration_reviewed_at?->toDateTimeString() ?? 'n/a',
                    ));
                });

            return self::SUCCESS;
        }

        $deleted = 0;
        $skipped = 0;

        $query->orderBy('id')->chunkById(100, function ($users) use (&$deleted, &$skipped): void {
            foreach ($users as $user) {
                /** @var User $user */
                if ($this->hasOperationalLinks($user)) {
                    $skipped++;
                    $this->warn("Skipped #{$user->id} {$user->email}: still linked to courses or sessions.");

                    continue;
                }

                DB::transaction(function () use ($user, &$deleted): void {
                    $user->notifications()->delete();
                    $user->delete();
                    $deleted++;
                });
            }
        });

        $this->info("Deleted {$deleted} rejected application(s).");

        if ($skipped > 0) {
            $this->warn("Skipped {$skipped} account(s) with course or session links.");
        }

        return self::SUCCESS;
    }

    /**
     * @return Builder<User>
     */
    protected function eligibleQuery(\DateTimeInterface $cutoff): Builder
    {
        return User::query()
            ->whereIn('role', [Role::Student, Role::Teacher])
            ->where('registration_status', RegistrationStatus::Rejected)
            ->whereNotNull('registration_reviewed_at')
            ->where('registration_reviewed_at', '<=', $cutoff)
            ->whereDoesntHave('enrolledCourses')
            ->whereDoesntHave('taughtCourses')
            ->whereDoesntHave('taughtSessions');
    }

    protected function hasOperationalLinks(User $user): bool
    {
        return $user->enrolledCourses()->exists()
            || $user->taughtCourses()->exists()
            || $user->taughtSessions()->exists();
    }
}
