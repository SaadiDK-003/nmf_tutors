<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use App\Notifications\AssignmentFeedbackNotification;
use App\Notifications\AssignmentPublishedNotification;
use App\Notifications\AssignmentSubmittedNotification;
use App\Services\EmailNotificationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AssignmentEmailNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_publishing_assignment_notifies_students_and_respects_mail_toggle(): void
    {
        Notification::fake();

        app(EmailNotificationSettings::class)->update([
            'student.assignment_published' => false,
        ]);

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Website Development',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $this->actingAs($teacher)
            ->post('/assignments', [
                'title' => 'Build a landing page',
                'instructions' => 'Ship a simple page.',
                'course_id' => $course->id,
                'status' => 'published',
                'due_at' => now()->addDays(3)->toDateTimeString(),
            ])
            ->assertRedirect();

        Notification::assertSentTo(
            $student,
            AssignmentPublishedNotification::class,
            fn (AssignmentPublishedNotification $notification) => ! in_array('mail', $notification->via($student), true)
                && in_array('database', $notification->via($student), true),
        );
    }

    public function test_submission_and_feedback_mail_respect_toggles(): void
    {
        Notification::fake();

        app(EmailNotificationSettings::class)->update([
            'teacher.assignment_submitted' => true,
            'student.assignment_feedback' => false,
        ]);

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'HTML Basics',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $assignment = Assignment::factory()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'status' => 'published',
        ]);

        $this->actingAs($student)
            ->post('/assignments/'.$assignment->id.'/submit', [
                'notes' => 'Done.',
            ])
            ->assertRedirect('/assignments/'.$assignment->id);

        Notification::assertSentTo(
            $teacher,
            AssignmentSubmittedNotification::class,
            fn (AssignmentSubmittedNotification $notification) => in_array('mail', $notification->via($teacher), true)
                && in_array('database', $notification->via($teacher), true),
        );

        $submissionId = $assignment->submissions()->firstOrFail()->id;

        $this->actingAs($teacher)
            ->post('/assignments/'.$assignment->id.'/submissions/'.$submissionId.'/feedback', [
                'feedback' => 'Nice work.',
            ])
            ->assertRedirect();

        Notification::assertSentTo(
            $student,
            AssignmentFeedbackNotification::class,
            fn (AssignmentFeedbackNotification $notification) => ! in_array('mail', $notification->via($student), true)
                && in_array('database', $notification->via($student), true),
        );
    }
}
