<?php

namespace App\Notifications;

use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PortalAccountApprovedNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(
        public string $temporaryPassword,
        public string $roleLabel = 'teacher',
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $key = $this->roleLabel === 'student'
            ? 'student.portal_approved'
            : 'teacher.portal_approved';

        return $this->withOptionalMail([], $key);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $roleName = $this->roleLabel === 'teacher' ? 'teacher' : 'student';

        return NmfMail::message(
            subject: 'Welcome to NMF Tutors — your '.$roleName.' account is ready',
            recipientName: (string) $notifiable->name,
            intro: 'Great news — your NMF Tutors '.$roleName.' application has been approved. Sign in with the temporary password below, then choose your own secure password.',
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
