<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Notifications\ClassScheduledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationLiveScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_alerts_show_current_class_time_after_reschedule(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Quran Foundations',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Nazra Class',
            'starts_at' => now()->addDays(2)->setTime(22, 0),
            'ends_at' => now()->addDays(2)->setTime(23, 30),
            'meet_link' => 'https://meet.google.com/demo',
            'status' => 'scheduled',
        ]);

        $student->notify(new ClassScheduledNotification($session));

        $notification = $student->notifications()->firstOrFail();
        $data = $notification->data;
        $data['body'] = 'Class for Nazra · Tue, Oct 6, 2026 7:15 PM';
        $notification->forceFill(['data' => $data])->save();

        $expectedBody = $session->fresh()->title.' · '.$session->fresh()->formatWhen();

        $this->actingAs($student)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->where('upcoming.0.body', $expectedBody));

        $this->assertStringNotContainsString('Oct 6, 2026', $expectedBody);
    }
}
