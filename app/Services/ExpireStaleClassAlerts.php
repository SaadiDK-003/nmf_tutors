<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\User;

class ExpireStaleClassAlerts
{
    /**
     * @var list<string>
     */
    public const EXPIRABLE_TYPES = [
        'class_scheduled',
        'class_rescheduled',
        'makeup_class_scheduled',
        'class_reminder',
    ];

    /**
     * Mark schedule/reminder alerts as read once their class has ended.
     *
     * @return int Number of notifications marked as read
     */
    public function forUser(User $user): int
    {
        $unread = $user->unreadNotifications()
            ->whereIn('data->type', self::EXPIRABLE_TYPES)
            ->get();

        if ($unread->isEmpty()) {
            return 0;
        }

        $sessionIds = $unread
            ->map(fn ($notification) => $notification->data['class_session_id'] ?? null)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($sessionIds->isEmpty()) {
            return 0;
        }

        $endedSessionIds = ClassSession::query()
            ->whereIn('id', $sessionIds)
            ->where('ends_at', '<', now())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($endedSessionIds === []) {
            return 0;
        }

        $endedLookup = array_fill_keys($endedSessionIds, true);
        $marked = 0;

        foreach ($unread as $notification) {
            $sessionId = isset($notification->data['class_session_id'])
                ? (int) $notification->data['class_session_id']
                : null;

            if ($sessionId === null || ! isset($endedLookup[$sessionId])) {
                continue;
            }

            $notification->markAsRead();
            $marked++;
        }

        return $marked;
    }
}
