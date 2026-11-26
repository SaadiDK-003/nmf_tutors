<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use App\Services\EmailNotificationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class AssignmentNotifierMailFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_publishing_assignment_still_succeeds_when_mail_transport_rejects_recipient(): void
    {
        app(EmailNotificationSettings::class)->update([
            'student.assignment_published' => true,
        ]);

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create([
            'email' => 'invalid-mailbox@nmftutors.com',
        ]);
        $course = Course::query()->create([
            'title' => 'Mail Failure Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        Notification::shouldReceive('sendNow')
            ->once()
            ->withArgs(function ($recipients, $notification, $channels): bool {
                return $channels === ['database'];
            })
            ->andReturnNull();

        Notification::shouldReceive('sendNow')
            ->once()
            ->withArgs(function ($recipients, $notification, $channels): bool {
                return $channels === ['mail'];
            })
            ->andThrow(new RuntimeException('Expected response code "250/251/252" but got code "550", with message "550 No Such User Here".'));

        $this->actingAs($teacher)
            ->post('/assignments', [
                'title' => 'Homework despite bad mailbox',
                'instructions' => 'Should still save.',
                'course_id' => $course->id,
                'status' => 'published',
                'due_at' => now()->addDays(2)->toDateTimeString(),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('assignments', [
            'title' => 'Homework despite bad mailbox',
            'course_id' => $course->id,
            'status' => 'published',
        ]);

        $this->assertSame(1, Assignment::query()->count());
    }
}
