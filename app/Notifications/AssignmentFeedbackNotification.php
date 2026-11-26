<?php

namespace App\Notifications;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssignmentFeedbackNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(
        public Assignment $assignment,
        public AssignmentSubmission $submission,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalMail(['database'], 'student.assignment_feedback');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $assignment = $this->assignment->loadMissing(['course', 'teacher']);

        return NmfMail::message(
            subject: 'Feedback on: '.$assignment->title,
            recipientName: (string) $notifiable->name,
            intro: 'Your teacher left feedback on your assignment.',
            details: [
                'Course' => $assignment->course?->title,
                'Assignment' => $assignment->title,
                'Teacher' => $assignment->teacher?->name,
            ],
            actionText: 'View feedback',
            actionUrl: url('/assignments/'.$assignment->id),
            nextStep: 'Open the assignment to read the feedback under Your submission.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $assignment = $this->assignment->loadMissing(['course']);

        return [
            'type' => 'assignment_feedback',
            'title' => 'Assignment feedback',
            'body' => $assignment->title.($assignment->course?->title ? ' · '.$assignment->course->title : ''),
            'assignment_id' => $assignment->id,
            'submission_id' => $this->submission->id,
            'action_url' => '/assignments/'.$assignment->id,
            'action_label' => 'View feedback',
            'course' => $assignment->course?->title,
        ];
    }
}
