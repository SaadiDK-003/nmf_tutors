<?php

namespace App\Notifications;

use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeacherApplicationRejectedNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(
        public string $reason,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalMail([], 'teacher.application_rejected');
    }

    public function toMail(object $notifiable): MailMessage
    {
        return NmfMail::message(
            subject: 'Update on your NMF Tutors teacher application',
            recipientName: (string) $notifiable->name,
            intro: 'Thank you for applying to teach with NMF Tutors. After reviewing your application, we are unable to approve it at this time.',
            details: [
                'Reason' => $this->reason,
            ],
            nextStep: 'If you have questions, contact NMF Tutors support. We appreciate your interest.',
        );
    }
}
