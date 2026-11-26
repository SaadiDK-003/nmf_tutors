<?php

namespace App\Notifications;

use App\Models\ClassSession;
use App\Models\MakeupRequest;
use App\Models\User;
use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MakeupClassRequestedNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(
        public MakeupRequest $makeupRequest,
        public ClassSession $session,
        public User $student,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalMail(['database'], 'admin.makeup_requested');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $session = $this->session->loadMissing(['course', 'teacher']);

        return NmfMail::message(
            subject: 'Makeup requested: '.$session->title,
            recipientName: NmfMail::recipientDisplayName($notifiable),
            intro: $this->student->name.' requested a makeup class after missing a session.',
            details: [
                'Student' => $this->student->name,
                'Course' => $session->course?->title ?? $session->title,
                'Original class' => $session->formatWhen(),
            ],
            actionText: 'Open scheduling',
            actionUrl: url('/admin/sessions'),
            nextStep: 'Schedule a one-off makeup from Admin → Scheduling, then students and the teacher are notified.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $session = $this->session->loadMissing(['course']);

        return [
            'type' => 'makeup_requested',
            'title' => 'Makeup class requested',
            'body' => $this->student->name.' · '.$session->title.' · '.$session->formatWhen(),
            'class_session_id' => $session->id,
            'makeup_request_id' => $this->makeupRequest->id,
            'student_id' => $this->student->id,
            'action_url' => '/admin/sessions',
            'action_label' => 'Schedule makeup',
            'course' => $session->course?->title,
        ];
    }
}
