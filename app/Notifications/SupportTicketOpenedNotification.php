<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SupportTicketOpenedNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(public SupportTicket $ticket)
    {
        $this->ticket->loadMissing('teacher:id,name,email');
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalMail(['database'], 'admin.support_ticket_opened');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $teacherName = $this->ticket->teacher?->name ?? 'A teacher';

        return NmfMail::message(
            subject: 'New support ticket: '.$this->ticket->subject,
            recipientName: NmfMail::recipientDisplayName($notifiable),
            intro: $teacherName.' opened a support ticket.',
            details: [
                'Teacher' => $teacherName,
                'Subject' => $this->ticket->subject,
                'Message' => $this->ticket->description,
            ],
            actionText: 'Open ticket',
            actionUrl: url('/support/'.$this->ticket->id),
            nextStep: 'Reply from the portal so the teacher sees your response in Support.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $teacherName = $this->ticket->teacher?->name ?? 'A teacher';

        return [
            'type' => 'support_ticket_opened',
            'title' => 'New support ticket',
            'body' => $teacherName.' · '.$this->ticket->subject,
            'action_url' => '/support/'.$this->ticket->id,
            'action_label' => 'Open ticket',
            'support_ticket_id' => $this->ticket->id,
        ];
    }
}
