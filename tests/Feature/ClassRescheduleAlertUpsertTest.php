<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Notifications\ClassRescheduledNotification;
use App\Notifications\ClassScheduledNotification;
use App\Services\ClassSessionNotifier;
use App\Services\EmailNotificationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClassRescheduleAlertUpsertTest extends TestCase
{
    use RefreshDatabase;

    public function test_reschedule_updates_existing_alert_instead_of_stacking(): void
    {
        app(EmailNotificationSettings::class)->update([
            'student.class_scheduled' => true,
            'student.class_rescheduled' => true,
        ]);

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Quran',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Nazra Class',
            'starts_at' => now()->addDay()->setTime(10, 0),
            'ends_at' => now()->addDay()->setTime(11, 0),
            'meet_link' => 'https://meet.google.com/demo',
            'status' => 'scheduled',
        ]);

        $student->notify(new ClassScheduledNotification($session));
        $this->assertSame(1, $student->notifications()->count());

        $session->update([
            'starts_at' => now()->addDays(2)->setTime(18, 0),
            'ends_at' => now()->addDays(2)->setTime(19, 0),
        ]);

        Notification::fake();
        app(ClassSessionNotifier::class)->notifyRescheduled($session->fresh());

        Notification::assertSentTo($student, ClassRescheduledNotification::class);

        $this->assertSame(1, $student->fresh()->notifications()->count());

        $alert = $student->notifications()->first();
        $this->assertSame(ClassRescheduledNotification::class, $alert->type);
        $this->assertSame('Class rescheduled', $alert->data['title']);
        $this->assertSame($session->id, $alert->data['class_session_id']);
        $this->assertNull($alert->read_at);

        $session->update([
            'starts_at' => now()->addDays(3)->setTime(20, 0),
            'ends_at' => now()->addDays(3)->setTime(21, 0),
        ]);
        app(ClassSessionNotifier::class)->notifyRescheduled($session->fresh());

        $this->assertSame(1, $student->fresh()->notifications()->count());
    }
}
