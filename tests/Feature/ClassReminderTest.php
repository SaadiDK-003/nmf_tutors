<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Notifications\ClassReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClassReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_ten_minute_reminder_is_sent_even_if_schedule_alert_was_read(): void
    {
        Notification::fake();

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Nazra',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Class for Nazra',
            'starts_at' => now()->addMinutes(10),
            'ends_at' => now()->addMinutes(70),
            'meet_link' => 'https://meet.google.com/demo-room',
            'status' => 'scheduled',
            'reminder_24h_sent_at' => now()->subDay(),
            'reminder_1h_sent_at' => now()->subMinutes(50),
            'reminder_10m_sent_at' => null,
        ]);

        $this->artisan('classes:send-reminders')->assertSuccessful();

        Notification::assertSentTo(
            $student,
            ClassReminderNotification::class,
            fn (ClassReminderNotification $notification) => $notification->window === '10m'
                && $notification->session->is($session),
        );

        Notification::assertSentTo(
            $teacher,
            ClassReminderNotification::class,
            fn (ClassReminderNotification $notification) => $notification->window === '10m',
        );

        $this->assertNotNull($session->fresh()->reminder_10m_sent_at);
    }

    public function test_ten_minute_reminder_is_not_sent_twice(): void
    {
        Notification::fake();

        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Fiqh',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Already reminded',
            'starts_at' => now()->addMinutes(10),
            'ends_at' => now()->addMinutes(70),
            'meet_link' => 'https://meet.google.com/demo-room',
            'status' => 'scheduled',
            'reminder_10m_sent_at' => now()->subMinute(),
        ]);

        $this->artisan('classes:send-reminders')->assertSuccessful();

        Notification::assertNothingSent();
    }
}
