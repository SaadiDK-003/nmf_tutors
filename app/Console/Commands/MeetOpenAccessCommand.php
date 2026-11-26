<?php

namespace App\Console\Commands;

use App\Models\ClassSession;
use App\Models\Course;
use App\Services\GoogleMeetService;
use Illuminate\Console\Command;

class MeetOpenAccessCommand extends Command
{
    protected $signature = 'meet:open-access';

    protected $description = 'Set existing Google Meet rooms to accessType OPEN so anyone with the link can join without knocking';

    public function handle(GoogleMeetService $googleMeet): int
    {
        if (! $googleMeet->isConfigured()) {
            $this->error('Google Meet is not configured. Set GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, and GOOGLE_REFRESH_TOKEN.');

            return self::FAILURE;
        }

        /** @var array<string, true> $seen */
        $seen = [];
        $opened = 0;
        $skipped = 0;
        $failed = 0;

        $links = Course::query()
            ->whereNotNull('default_meet_link')
            ->where('default_meet_link', '!=', '')
            ->pluck('default_meet_link')
            ->merge(
                ClassSession::query()
                    ->whereNotNull('meet_link')
                    ->where('meet_link', '!=', '')
                    ->where('status', '!=', 'cancelled')
                    ->pluck('meet_link'),
            );

        foreach ($links as $link) {
            $code = $googleMeet->extractMeetCode((string) $link);

            if ($code === null) {
                $skipped++;

                continue;
            }

            if (isset($seen[$code])) {
                continue;
            }

            $seen[$code] = true;

            if ($googleMeet->ensureOpenAccess((string) $link)) {
                $opened++;
                $this->line("OPEN: {$code}");
            } else {
                $failed++;
                $this->warn("Skipped/failed: {$code}");
            }
        }

        $this->info("Done. Opened: {$opened}. Failed/skipped: {$failed}. Invalid links skipped: {$skipped}. Unique codes: ".count($seen).'.');

        return self::SUCCESS;
    }
}
