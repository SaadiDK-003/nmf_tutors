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

class ClassRescheduledNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(public ClassSession $session) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        // Database alert is upserted by ClassSessionNotifier (one row per class).
        return $this->withOptionalRoleMail([], $notifiable, 'class_rescheduled');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $session = $this->session->loadMissing(['course', 'teacher']);

        return NmfMail::message(
            subject: 'Class rescheduled: '.$session->title,
            recipientName: (string) $notifiable->name,
            intro: 'A class on your timetable has been updated.',
            details: [
                'Course' => $session->course?->title,
                'Class' => $session->title,
                'New time' => $session->formatWhen(),
                'Teacher' => $session->teacher?->name,
            ],
            actionText: 'Open timetable',
            actionUrl: $this->timetableUrl($notifiable),
            nextStep: 'Join Meet unlocks on your timetable 10 minutes before class starts.',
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
            'type' => 'class_rescheduled',
            'title' => 'Class rescheduled',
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
