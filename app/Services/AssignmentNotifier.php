<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\User;
use App\Notifications\AssignmentFeedbackNotification;
use App\Notifications\AssignmentPublishedNotification;
use App\Notifications\AssignmentSubmittedNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class AssignmentNotifier
{
    public function notifyPublished(Assignment $assignment): void
    {
        if ($assignment->status !== 'published') {
            return;
        }

        $students = $assignment->notifiableStudents();

        if ($students->isEmpty()) {
            return;
        }

        $notification = new AssignmentPublishedNotification($assignment);

        $this->sendDatabase($students, $notification, 'assignment_published', [
            'assignment_id' => $assignment->id,
        ]);

        if (! app(EmailNotificationSettings::class)->enabled('student.assignment_published')) {
            return;
        }

        $this->sendMail($students, $notification, 'assignment_published', [
            'assignment_id' => $assignment->id,
        ]);
    }

    public function notifySubmitted(Assignment $assignment, User $student, bool $isUpdate = false): void
    {
        $assignment->loadMissing('teacher');

        if (! $assignment->teacher) {
            return;
        }

        $notification = new AssignmentSubmittedNotification($assignment, $student, $isUpdate);
        $recipients = collect([$assignment->teacher]);

        $this->sendDatabase($recipients, $notification, 'assignment_submitted', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        if (! app(EmailNotificationSettings::class)->enabled('teacher.assignment_submitted')) {
            return;
        }

        $this->sendMail($recipients, $notification, 'assignment_submitted', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);
    }

    public function notifyFeedback(Assignment $assignment, AssignmentSubmission $submission): void
    {
        $submission->loadMissing('student');

        if (! $submission->student) {
            return;
        }

        $notification = new AssignmentFeedbackNotification($assignment, $submission);
        $recipients = collect([$submission->student]);

        $this->sendDatabase($recipients, $notification, 'assignment_feedback', [
            'assignment_id' => $assignment->id,
            'submission_id' => $submission->id,
        ]);

        if (! app(EmailNotificationSettings::class)->enabled('student.assignment_feedback')) {
            return;
        }

        $this->sendMail($recipients, $notification, 'assignment_feedback', [
            'assignment_id' => $assignment->id,
            'submission_id' => $submission->id,
        ]);
    }

    /**
     * @param  Collection<int, User>|\Illuminate\Database\Eloquent\Collection<int, User>|list<User>  $recipients
     */
    protected function sendDatabase(iterable $recipients, object $notification, string $context, array $meta = []): void
    {
        try {
            Notification::sendNow($recipients, $notification, ['database']);
        } catch (Throwable $exception) {
            Log::error("Failed to store {$context} notification.", [
                ...$meta,
                'exception' => $exception->getMessage(),
            ]);
            report($exception);
        }
    }

    /**
     * @param  Collection<int, User>|\Illuminate\Database\Eloquent\Collection<int, User>|list<User>  $recipients
     */
    protected function sendMail(iterable $recipients, object $notification, string $context, array $meta = []): void
    {
        try {
            Notification::sendNow($recipients, $notification, ['mail']);
        } catch (Throwable $exception) {
            Log::error("Failed to email {$context} notification.", [
                ...$meta,
                'exception' => $exception->getMessage(),
            ]);
            report($exception);
        }
    }
}
