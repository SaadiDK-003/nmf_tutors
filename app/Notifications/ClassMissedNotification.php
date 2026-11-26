<?php

namespace App\Notifications;

use App\Models\ClassSession;
use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClassMissedNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(public ClassSession $session) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalMail(['database'], 'student.missed_class');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $session = $this->session->loadMissing(['course']);

        return NmfMail::message(
            subject: 'Missed class: '.$session->title,
            recipientName: (string) $notifiable->name,
            intro: 'You were marked absent for a class on NMF Tutors.',
            details: [
                'Course' => $session->course?->title,
                'Class' => $session->title,
                'When' => $session->formatWhen(),
            ],
            actionText: 'Open alerts',
            actionUrl: url('/notifications'),
            nextStep: 'If you need a makeup class, you can request one from Alerts when available.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $session = $this->session->loadMissing(['course']);

        return [
            'type' => 'missed_class',
            'title' => 'Missed class',
            'body' => $session->title.' · You missed this class · '.$session->formatWhen(),
            'class_session_id' => $session->id,
            'meet_link' => null,
            'action_url' => '/notifications',
            'action_label' => 'Open alerts',
            'course' => $session->course?->title,
        ];
    }
}
