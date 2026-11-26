<?php

namespace App\Support;

use App\Models\User;
use App\Services\EmailNotificationSettings;

trait GatesOutboundMail
{
    /**
     * @param  list<string>  $channels
     * @return list<string>
     */
    protected function withOptionalMail(array $channels, string $mailKey): array
    {
        if (app(EmailNotificationSettings::class)->enabled($mailKey)) {
            $channels[] = 'mail';
        }

        return array_values(array_unique($channels));
    }

    /**
     * @param  list<string>  $channels
     * @return list<string>
     */
    protected function withOptionalRoleMail(array $channels, object $notifiable, string $type): array
    {
        if (! $notifiable instanceof User) {
            return $channels;
        }

        if (app(EmailNotificationSettings::class)->scheduleMailAllowed($type, $notifiable)) {
            $channels[] = 'mail';
        }

        return array_values(array_unique($channels));
    }

    /**
     * @param  list<string>  $channels
     * @return list<string>
     */
    protected function withOptionalReminderMail(array $channels, object $notifiable, string $window): array
    {
        if ($notifiable instanceof User
            && app(EmailNotificationSettings::class)->reminderMailAllowedFor($notifiable, $window)) {
            $channels[] = 'mail';
        }

        return array_values(array_unique($channels));
    }
}
