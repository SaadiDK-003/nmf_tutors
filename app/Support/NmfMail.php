<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class NmfMail
{
    /**
     * Display name for mail greetings (User or on-demand admin inbox).
     */
    public static function recipientDisplayName(object $notifiable): string
    {
        if ($notifiable instanceof User && filled($notifiable->name)) {
            return (string) $notifiable->name;
        }

        $route = $notifiable->routes['mail'] ?? null;

        if (is_array($route)) {
            $name = reset($route);

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        if (isset($notifiable->name) && is_string($notifiable->name) && $notifiable->name !== '') {
            return $notifiable->name;
        }

        return 'Admin';
    }

    /**
     * Build a consistent NMF Tutors notification email.
     *
     * @param  array<string, string|null>  $details
     */
    public static function message(
        string $subject,
        string $recipientName,
        string $intro,
        array $details = [],
        ?string $actionText = null,
        ?string $actionUrl = null,
        ?string $nextStep = null,
    ): MailMessage {
        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting('Hello '.$recipientName.',')
            ->line($intro);

        foreach ($details as $label => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $mail->line('**'.$label.':** '.$value);
        }

        if (filled($actionText) && filled($actionUrl)) {
            $mail->action($actionText, $actionUrl);
        }

        if (filled($nextStep)) {
            $mail->line($nextStep);
        }

        return $mail;
    }
}
