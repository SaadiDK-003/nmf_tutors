<?php

namespace App\Notifications;

use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeacherPortalAccountCreatedNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(public string $temporaryPassword) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalMail([], 'teacher.portal_created_home');
    }

    public function toMail(object $notifiable): MailMessage
    {
        return NmfMail::message(
            subject: 'Your NMF Tutors teacher account',
            recipientName: (string) $notifiable->name,
            intro: 'An administrator created your teacher portal account on NMF Tutors. Sign in with the temporary password below, then choose your own password.',
            details: [
                'Login email' => $notifiable->email,
                'Temporary password' => $this->temporaryPassword,
            ],
            actionText: 'Sign in',
            actionUrl: url('/login?email='.rawurlencode((string) $notifiable->email)),
            nextStep: 'If you did not expect this email, contact NMF Tutors support.',
        );
    }
}
