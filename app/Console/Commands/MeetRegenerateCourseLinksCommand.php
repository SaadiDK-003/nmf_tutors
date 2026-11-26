<?php

namespace App\Console\Commands;

use App\Models\ClassSession;
use App\Models\Course;
use App\Services\GoogleMeetService;
use Illuminate\Console\Command;

class MeetRegenerateCourseLinksCommand extends Command
{
    protected $signature = 'meet:regenerate-course-links
                            {--dry-run : Show what would change without calling Google or saving}
                            {--course= : Only regenerate a single course id}';

    protected $description = 'Create a new OPEN Google Meet room for each course and update locked course + upcoming session links';

    public function handle(GoogleMeetService $googleMeet): int
    {
        if (! $this->option('dry-run') && ! $googleMeet->isConfigured()) {
            $this->error('Google Meet is not configured. Set GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, and GOOGLE_REFRESH_TOKEN.');

            return self::FAILURE;
        }

        $query = Course::query()->orderBy('id');

        if ($this->option('course') !== null) {
            $query->whereKey((int) $this->option('course'));
        }

        $courses = $query->get(['id', 'title', 'default_meet_link', 'reuse_meet_link']);

        if ($courses->isEmpty()) {
            $this->warn('No courses found.');

            return self::SUCCESS;
        }

        $updated = 0;
        $failed = 0;

        foreach ($courses as $course) {
            $old = $course->default_meet_link ?: '(none)';

            if ($this->option('dry-run')) {
                $this->line("[dry-run] Course #{$course->id} {$course->title}: would replace {$old}");

                continue;
            }

            try {
                $meeting = $googleMeet->createMeeting(
                    $course->title.' (fixed room)',
                    now()->addDay()->setTime(10, 0),
                    now()->addDay()->setTime(11, 0),
                    'Regenerated OPEN Google Meet room for course '.$course->title,
                );

                $course->forceFill([
                    'default_meet_link' => $meeting['meet_link'],
                    'reuse_meet_link' => true,
                ])->save();

                $sessionCount = ClassSession::query()
                    ->where('course_id', $course->id)
                    ->where('status', '!=', 'cancelled')
                    ->where(function ($q): void {
                        $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
                    })
                    ->update([
                        'meet_link' => $meeting['meet_link'],
                        'meet_code' => $meeting['meet_code'],
                        'google_event_id' => $meeting['google_event_id'],
                        'meet_is_demo' => false,
                    ]);

                $updated++;
                $this->info("Course #{$course->id} {$course->title}");
                $this->line("  old: {$old}");
                $this->line("  new: {$meeting['meet_link']} (updated {$sessionCount} upcoming sessions)");
            } catch (\Throwable $exception) {
                $failed++;
                report($exception);
                $this->error("Course #{$course->id} {$course->title}: ".$exception->getMessage());
            }
        }

        $this->newLine();
        $this->info($this->option('dry-run')
            ? 'Dry run complete. Re-run without --dry-run to apply.'
            : "Done. Updated: {$updated}. Failed: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
