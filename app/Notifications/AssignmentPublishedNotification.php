<?php

namespace App\Notifications;

use App\Models\Assignment;
use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssignmentPublishedNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(public Assignment $assignment) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalMail(['database'], 'student.assignment_published');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $assignment = $this->assignment->loadMissing(['course', 'teacher']);

        return NmfMail::message(
            subject: 'New assignment: '.$assignment->title,
            recipientName: (string) $notifiable->name,
            intro: 'A new assignment is ready for you on NMF Tutors.',
            details: [
                'Course' => $assignment->course?->title,
                'Assignment' => $assignment->title,
                'Due' => $assignment->due_at?->timezone(config('app.timezone'))->format('D, M j · g:i A'),
                'Teacher' => $assignment->teacher?->name,
            ],
            actionText: 'Open assignment',
            actionUrl: url('/assignments/'.$assignment->id),
            nextStep: 'Submit your work from the assignment page before the due date when one is set.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $assignment = $this->assignment->loadMissing(['course']);

        return [
            'type' => 'assignment_published',
            'title' => 'New assignment',
            'body' => $assignment->title.($assignment->course?->title ? ' · '.$assignment->course->title : ''),
            'assignment_id' => $assignment->id,
            'action_url' => '/assignments/'.$assignment->id,
            'action_label' => 'Open assignment',
            'course' => $assignment->course?->title,
        ];
    }
}
