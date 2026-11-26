<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\User;
use App\Notifications\ClassRescheduledNotification;
use App\Notifications\ClassScheduledNotification;
use App\Notifications\MakeupClassScheduledNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class ClassSessionNotifier
{
    public function notifyScheduled(ClassSession $session): void
    {
        $session->loadMissing(['course.students', 'teacher']);

        $notification = $session->source === 'manual'
            ? new MakeupClassScheduledNotification($session)
            : new ClassScheduledNotification($session);

        Notification::send(
            $session->notifiableParticipants(),
            $notification,
        );
    }

    /**
     * Refresh the existing schedule alert for this class (do not stack duplicates).
     * Still emails participants about the change.
     */
    public function notifyRescheduled(ClassSession $session): void
    {
        $session->loadMissing(['course.students', 'teacher']);

        foreach ($session->notifiableParticipants() as $participant) {
            if ($participant instanceof User) {
                $this->upsertScheduleAlert($participant, $session);
            }
        }

        // Email only — database row was upserted above.
        Notification::send(
            $session->notifiableParticipants(),
            new ClassRescheduledNotification($session),
        );
    }

    protected function upsertScheduleAlert(User $user, ClassSession $session): void
    {
        $payload = (new ClassRescheduledNotification($session))->toArray($user);

        $existing = $user->notifications()
            ->whereIn('type', [
                ClassScheduledNotification::class,
                ClassRescheduledNotification::class,
                MakeupClassScheduledNotification::class,
            ])
            ->where('data->class_session_id', $session->id)
            ->latest()
            ->get();

        if ($existing->isEmpty()) {
            $user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => ClassRescheduledNotification::class,
                'data' => $payload,
                'read_at' => null,
            ]);

            return;
        }

        /** @var DatabaseNotification $keep */
        $keep = $existing->first();
        $keep->forceFill([
            'type' => ClassRescheduledNotification::class,
            'data' => $payload,
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ])->save();

        $existing->slice(1)->each(fn (DatabaseNotification $duplicate) => $duplicate->delete());
    }
}
