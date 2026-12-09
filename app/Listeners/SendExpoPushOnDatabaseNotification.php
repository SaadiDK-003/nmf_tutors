<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\ExpoPushSender;
use Illuminate\Notifications\Events\NotificationSent;

class SendExpoPushOnDatabaseNotification
{
    public function __construct(private ExpoPushSender $expoPushSender) {}

    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'database') {
            return;
        }

        $notifiable = $event->notifiable;
        if (! $notifiable instanceof User) {
            return;
        }

        if (! $notifiable->isStudent() && ! $notifiable->isTeacher() && ! $notifiable->isAdmin()) {
            return;
        }

        if (! $notifiable->deviceTokens()->exists()) {
            return;
        }

        $payload = method_exists($event->notification, 'toArray')
            ? $event->notification->toArray($notifiable)
            : [];

        $title = is_string($payload['title'] ?? null) && $payload['title'] !== ''
            ? $payload['title']
            : 'NMF Tutors';
        $body = is_string($payload['body'] ?? null) && $payload['body'] !== ''
            ? $payload['body']
            : 'You have a new alert.';

        $alertsPath = match (true) {
            $notifiable->isTeacher() => '/(teacher)/notifications',
            $notifiable->isAdmin() => '/(admin)/notifications',
            default => '/(tabs)/notifications',
        };

        $this->expoPushSender->sendToUser($notifiable, $title, $body, [
            'url' => $alertsPath,
            'type' => is_string($payload['type'] ?? null) ? $payload['type'] : null,
            'class_session_id' => $payload['class_session_id'] ?? null,
        ]);
    }
}
