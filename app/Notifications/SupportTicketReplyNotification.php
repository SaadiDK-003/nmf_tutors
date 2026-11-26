<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SupportTicketReplyNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    protected bool $mailOnly = false;

    public function __construct(
        public SupportTicket $ticket,
        public SupportTicketMessage $message,
    ) {
        $this->ticket->loadMissing('teacher:id,name,email');
        $this->message->loadMissing('user:id,name,role');
    }

    public function viaMailOnly(): static
    {
        $this->mailOnly = true;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $mailKey = $notifiable instanceof User && $notifiable->isTeacher()
            ? 'teacher.support_ticket_reply'
            : 'admin.support_ticket_reply';

        // Portal row is upserted by SupportTicketNotifier (one alert per ticket).
        $channels = $this->mailOnly ? [] : ['database'];

        return $this->withOptionalMail($channels, $mailKey);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $authorName = $this->message->user?->name ?? 'Someone';

        return NmfMail::message(
            subject: 'Support ticket reply: '.$this->ticket->subject,
            recipientName: NmfMail::recipientDisplayName($notifiable),
            intro: $authorName.' replied on “'.$this->ticket->subject.'”.',
            details: [
                'From' => $authorName,
                'Subject' => $this->ticket->subject,
                'Reply' => $this->message->body,
            ],
            actionText: 'Open ticket',
            actionUrl: url('/support/'.$this->ticket->id),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $authorName = $this->message->user?->name ?? 'Someone';

        return [
            'type' => 'support_ticket_reply',
            'title' => 'Support ticket reply',
            'body' => $authorName.' replied · '.$this->ticket->subject,
            'action_url' => '/support/'.$this->ticket->id,
            'action_label' => 'Open ticket',
            'support_ticket_id' => $this->ticket->id,
            'support_ticket_message_id' => $this->message->id,
            'count' => 1,
        ];
    }
}
