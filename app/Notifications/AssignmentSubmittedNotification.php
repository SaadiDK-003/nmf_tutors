<?php

namespace App\Notifications;

use App\Models\Assignment;
use App\Models\User;
use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssignmentSubmittedNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(
        public Assignment $assignment,
        public User $student,
        public bool $isUpdate = false,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalMail(['database'], 'teacher.assignment_submitted');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $assignment = $this->assignment->loadMissing(['course']);

        return NmfMail::message(
            subject: ($this->isUpdate ? 'Assignment updated: ' : 'Assignment submitted: ').$assignment->title,
            recipientName: (string) $notifiable->name,
            intro: $this->isUpdate
                ? $this->student->name.' updated their submission.'
                : $this->student->name.' submitted work for review.',
            details: [
                'Course' => $assignment->course?->title,
                'Assignment' => $assignment->title,
                'Student' => $this->student->name,
            ],
            actionText: 'Review submission',
            actionUrl: url('/assignments/'.$assignment->id),
            nextStep: 'Open the assignment to read notes, download files, and leave feedback.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $assignment = $this->assignment->loadMissing(['course']);

        return [
            'type' => 'assignment_submitted',
            'title' => $this->isUpdate ? 'Submission updated' : 'New submission',
            'body' => $this->student->name.' · '.$assignment->title,
            'assignment_id' => $assignment->id,
            'student_id' => $this->student->id,
            'action_url' => '/assignments/'.$assignment->id,
            'action_label' => 'Review submission',
            'course' => $assignment->course?->title,
        ];
    }
}
