<?php

namespace App\Notifications;

use App\Models\ClassSession;
use App\Models\User;
use App\Support\ClassTimetableLink;
use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MakeupClassScheduledNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(public ClassSession $session) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalRoleMail(['database'], $notifiable, 'makeup_scheduled');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $session = $this->session->loadMissing(['course', 'teacher']);
        $isStaff = $notifiable instanceof User && ($notifiable->isAdmin() || $notifiable->isTeacher());

        $details = [
            'Course' => $session->course?->title,
            'Class' => $session->title,
            'When' => $session->formatWhen(),
            'Teacher' => $session->teacher?->name,
        ];

        if ($isStaff && filled($session->meet_link)) {
            $details['Google Meet'] = $session->meet_link;
        }

        return NmfMail::message(
            subject: 'Makeup class scheduled: '.$session->title,
            recipientName: (string) $notifiable->name,
            intro: 'A makeup class has been scheduled on NMF Tutors.',
            details: $details,
            actionText: 'Open timetable',
            actionUrl: $this->timetableUrl($notifiable),
            nextStep: $isStaff
                ? null
                : 'Join Meet unlocks on your timetable 10 minutes before class starts.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $session = $this->session->loadMissing(['course']);
        $isStaff = $notifiable instanceof User && ($notifiable->isAdmin() || $notifiable->isTeacher());

        return [
            'type' => 'makeup_class_scheduled',
            'title' => 'Makeup class scheduled',
            'body' => $session->title.' · '.$session->formatWhen(),
            'class_session_id' => $session->id,
            'meet_link' => $isStaff ? $session->meet_link : null,
            'action_url' => $this->timetablePath($notifiable),
            'action_label' => 'Open timetable',
            'course' => $session->course?->title,
        ];
    }

    protected function timetablePath(object $notifiable): string
    {
        if ($notifiable instanceof User) {
            return ClassTimetableLink::pathFor($notifiable, $this->session);
        }

        return '/student/schedule';
    }

    protected function timetableUrl(object $notifiable): string
    {
        if ($notifiable instanceof User) {
            return ClassTimetableLink::urlFor($notifiable, $this->session);
        }

        return url('/student/schedule');
    }
}
