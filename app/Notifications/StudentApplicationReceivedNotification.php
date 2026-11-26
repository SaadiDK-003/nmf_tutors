<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StudentApplicationReceivedNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(public User $applicant) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalMail(['database'], 'admin.student_application_received');
    }

    public function toMail(object $notifiable): MailMessage
    {
        return NmfMail::message(
            subject: 'New student application: '.$this->applicant->name,
            recipientName: NmfMail::recipientDisplayName($notifiable),
            intro: $this->applicant->name.' has applied to join NMF Tutors as a student.',
            details: [
                'Applicant' => $this->applicant->name,
                'Email' => $this->applicant->email,
            ],
            actionText: 'Review application',
            actionUrl: url('/admin/student-applications?applicant='.$this->applicant->id),
            nextStep: 'Approve to create their portal login, or reject if they should not join.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'student_application',
            'title' => 'New student application',
            'body' => $this->applicant->name.' applied as a student. Open to review and approve.',
            'action_url' => '/admin/student-applications?applicant='.$this->applicant->id,
            'action_label' => 'Review application',
            'applicant_id' => $this->applicant->id,
        ];
    }
}
