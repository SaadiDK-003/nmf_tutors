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

class ClassReminderNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(
        public ClassSession $session,
        public string $window,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalReminderMail(['database'], $notifiable, $this->window);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $session = $this->session->loadMissing(['course']);

        return NmfMail::message(
            subject: $this->mailSubject($session),
            recipientName: (string) $notifiable->name,
            intro: $this->leadLine(),
            details: [
                'Course' => $session->course?->title,
                'Class' => $session->title,
                'When' => $session->formatWhen(),
            ],
            actionText: $this->window === '10m' ? 'Open timetable to join' : 'Open timetable',
            actionUrl: $this->timetableUrl($notifiable),
            nextStep: $this->window === '10m'
                ? 'Join Meet is available now on your timetable.'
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
            'type' => 'class_reminder',
            'window' => $this->window,
            'title' => $this->alertTitle(),
            'body' => $this->alertBody($session),
            'class_session_id' => $session->id,
            'meet_link' => $isStaff ? $session->meet_link : null,
            'action_url' => $this->timetablePath($notifiable),
            'action_label' => $this->window === '10m' ? 'Join class' : 'Open timetable',
            'course' => $session->course?->title,
        ];
    }

    protected function mailSubject(ClassSession $session): string
    {
        return match ($this->window) {
            '10m' => 'Starting soon: '.$session->title.' — Join Meet now',
            '1h' => 'Reminder: '.$session->title.' starts in about 1 hour',
            default => 'Reminder: '.$session->title.' is tomorrow',
        };
    }

    protected function leadLine(): string
    {
        return match ($this->window) {
            '10m' => 'Your class starts in about 10 minutes.',
            '1h' => 'Your class starts in about 1 hour.',
            default => 'Your class starts in about 24 hours.',
        };
    }

    protected function alertTitle(): string
    {
        return match ($this->window) {
            '10m' => 'Class starting soon',
            '1h' => 'Class in 1 hour',
            default => 'Class tomorrow',
        };
    }

    protected function alertBody(ClassSession $session): string
    {
        $when = $session->formatWhen();

        return match ($this->window) {
            '10m' => $session->title.' · Join Meet is open · '.$when,
            '1h' => $session->title.' starts in about 1 hour · '.$when,
            default => $session->title.' is tomorrow · '.$when,
        };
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
