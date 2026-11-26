<?php

namespace App\Notifications;

use App\Models\User;
use App\Services\RegistrationCatalogService;
use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeacherApplicationReceivedNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(public User $applicant) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalMail(['database'], 'admin.teacher_application_received');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subjects = app(RegistrationCatalogService::class)->subjectsLabelForUser($this->applicant);

        return NmfMail::message(
            subject: 'New teacher application: '.$this->applicant->name,
            recipientName: NmfMail::recipientDisplayName($notifiable),
            intro: $this->applicant->name.' has applied to join NMF Tutors as a teacher.',
            details: [
                'Applicant' => $this->applicant->name,
                'Email' => $this->applicant->email,
                'Subjects' => $subjects,
            ],
            actionText: 'Review application',
            actionUrl: url('/admin/teacher-applications?applicant='.$this->applicant->id),
            nextStep: 'Approve to create their portal login, or reject with a short reason.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'teacher_application',
            'title' => 'New teacher application',
            'body' => app(RegistrationCatalogService::class)->teacherApplicationAlertBody($this->applicant),
            'action_url' => '/admin/teacher-applications?applicant='.$this->applicant->id,
            'action_label' => 'Review application',
            'applicant_id' => $this->applicant->id,
        ];
    }
}
