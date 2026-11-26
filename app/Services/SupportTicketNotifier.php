<?php

namespace App\Services;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Notifications\SupportTicketOpenedNotification;
use App\Notifications\SupportTicketReplyNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

class SupportTicketNotifier
{
    public function __construct(protected AdminAlertNotifier $adminAlerts) {}

    public function notifyOpened(SupportTicket $ticket): void
    {
        $this->adminAlerts->notify(
            new SupportTicketOpenedNotification($ticket),
            'admin.support_ticket_opened',
            'support_ticket_opened:'.$ticket->id,
        );
    }

    /**
     * One portal alert per ticket (with a reply count). Still emails each new reply.
     */
    public function notifyReply(User $author, SupportTicket $ticket, SupportTicketMessage $message): void
    {
        $ticket->loadMissing(['teacher', 'assignedAdmin']);

        if ($author->isTeacher()) {
            $recipients = collect();

            if ($ticket->assignedAdmin && $ticket->assignedAdmin->is_active) {
                $recipients->push($ticket->assignedAdmin);
            } else {
                $recipients = $this->adminAlerts->activeAdmins();
            }

            $recipients = $recipients->reject(fn (User $user) => $user->is($author))->values();

            foreach ($recipients as $recipient) {
                $this->upsertReplyAlert($recipient, $ticket, $message);
            }

            if ($recipients->isNotEmpty()) {
                $this->adminAlerts->notifyMail(
                    (new SupportTicketReplyNotification($ticket, $message))->viaMailOnly(),
                    'admin.support_ticket_reply',
                    'support_ticket_reply:'.$ticket->id,
                );
            }

            return;
        }

        if ($author->isAdmin() && $ticket->teacher && $ticket->teacher->is_active) {
            $this->upsertReplyAlert($ticket->teacher, $ticket, $message);
            $ticket->teacher->notify((new SupportTicketReplyNotification($ticket, $message))->viaMailOnly());
        }
    }

    protected function upsertReplyAlert(User $user, SupportTicket $ticket, SupportTicketMessage $message): void
    {
        $payload = (new SupportTicketReplyNotification($ticket, $message))->toArray($user);

        $existing = $user->notifications()
            ->where('type', SupportTicketReplyNotification::class)
            ->where('data->support_ticket_id', $ticket->id)
            ->latest()
            ->get();

        if ($existing->isEmpty()) {
            $payload['count'] = 1;
            $user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => SupportTicketReplyNotification::class,
                'data' => $payload,
                'read_at' => null,
            ]);

            return;
        }

        /** @var DatabaseNotification $keep */
        $keep = $existing->first();
        $count = max(1, (int) ($keep->data['count'] ?? 1)) + 1;
        $payload['count'] = $count;
        $payload['body'] = $payload['body'].' · '.$count.' new replies';

        $keep->forceFill([
            'type' => SupportTicketReplyNotification::class,
            'data' => $payload,
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ])->save();

        $existing->slice(1)->each(fn (DatabaseNotification $duplicate) => $duplicate->delete());
    }
}
