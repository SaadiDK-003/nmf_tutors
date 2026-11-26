<?php

namespace App\Console\Commands;

use App\Models\ClassSession;
use App\Notifications\ClassReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendClassRemindersCommand extends Command
{
    protected $signature = 'classes:send-reminders';

    protected $description = 'Send email and in-app reminders for upcoming classes (24h, 1h, and 10m)';

    public function handle(): int
    {
        $this->sendWindow(
            column: 'reminder_24h_sent_at',
            window: '24h',
            from: now()->addHours(23),
            to: now()->addHours(25),
        );

        $this->sendWindow(
            column: 'reminder_1h_sent_at',
            window: '1h',
            from: now()->addMinutes(50),
            to: now()->addMinutes(70),
        );

        // Aligns with Meet join unlock (~10 minutes before start).
        $this->sendWindow(
            column: 'reminder_10m_sent_at',
            window: '10m',
            from: now()->addMinutes(5),
            to: now()->addMinutes(15),
        );

        return self::SUCCESS;
    }

    protected function sendWindow(
        string $column,
        string $window,
        $from,
        $to,
    ): void {
        ClassSession::query()
            ->with(['course.students', 'teacher'])
            ->where('status', 'scheduled')
            ->whereNull($column)
            ->whereBetween('starts_at', [$from, $to])
            ->each(function (ClassSession $session) use ($column, $window): void {
                Notification::send(
                    $session->notifiableParticipants(),
                    new ClassReminderNotification($session, $window),
                );

                $session->forceFill([$column => now()])->save();

                $this->info("Sent {$window} reminder for session #{$session->id}");
            });
    }
}
