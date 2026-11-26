<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Notifications\ClassMissedNotification;
use App\Notifications\ClassReminderNotification;
use App\Notifications\ClassScheduledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExpireStaleClassAlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_past_class_schedule_and_reminder_alerts_are_auto_marked_read_on_alerts_page(): void
    {
        [$student, $pastSession, $futureSession] = $this->studentWithPastAndFutureSessions();

        $student->notify(new ClassScheduledNotification($pastSession));
        $student->notify(new ClassReminderNotification($pastSession, '1h'));
        $student->notify(new ClassScheduledNotification($futureSession));

        $this->assertSame(3, $student->unreadNotifications()->count());

        $this->actingAs($student)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->has('upcoming', 1)
                ->where('upcoming.0.class_session_id', $futureSession->id)
                ->where('upcoming.0.read_at', null));

        $this->assertNotNull(
            $student->notifications()
                ->where('data->type', 'class_scheduled')
                ->where('data->class_session_id', $pastSession->id)
                ->value('read_at'),
        );
        $this->assertNotNull(
            $student->notifications()
                ->where('data->type', 'class_reminder')
                ->where('data->class_session_id', $pastSession->id)
                ->value('read_at'),
        );
        $this->assertNull(
            $student->notifications()
                ->where('data->type', 'class_scheduled')
                ->where('data->class_session_id', $futureSession->id)
                ->value('read_at'),
        );
        $this->assertSame(1, $student->fresh()->unreadNotifications()->count());
    }

    public function test_unread_count_share_auto_marks_past_class_alerts(): void
    {
        [$student, $pastSession] = $this->studentWithPastAndFutureSessions();

        $student->notify(new ClassScheduledNotification($pastSession));
        $this->assertSame(1, $student->unreadNotifications()->count());

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.unread_count', 0));

        $this->assertNotNull($student->notifications()->first()?->read_at);
    }

    public function test_missed_class_alerts_stay_unread_after_class_ends(): void
    {
        [$student, $pastSession] = $this->studentWithPastAndFutureSessions();

        $student->notify(new ClassMissedNotification($pastSession));
        $this->assertSame(1, $student->unreadNotifications()->count());

        $this->actingAs($student)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->has('missed', 1)
                ->where('missed.0.type', 'missed_class')
                ->where('missed.0.read_at', null));

        $this->assertNull($student->notifications()->first()?->read_at);
        $this->assertSame(1, $student->fresh()->unreadNotifications()->count());
    }

    public function test_mark_all_read_clears_shared_unread_count(): void
    {
        [$student, $pastSession] = $this->studentWithPastAndFutureSessions();

        $student->notify(new ClassMissedNotification($pastSession));
        $this->assertSame(1, $student->unreadNotifications()->count());

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.unread_count', 1));

        $this->actingAs($student)
            ->post('/notifications/read-all')
            ->assertRedirect();

        $this->assertSame(0, $student->fresh()->unreadNotifications()->count());

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.unread_count', 0));
    }

    /**
     * @return array{0: User, 1: ClassSession, 2: ClassSession}
     */
    protected function studentWithPastAndFutureSessions(): array
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Expire Alerts Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $pastSession = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Past class',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'meet_link' => 'https://meet.google.com/past-expire',
            'status' => 'completed',
        ]);

        $futureSession = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Future class',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'meet_link' => 'https://meet.google.com/future-expire',
            'status' => 'scheduled',
        ]);

        return [$student, $pastSession, $futureSession];
    }
}
