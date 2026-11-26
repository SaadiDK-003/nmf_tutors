<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Notifications\ClassScheduledNotification;
use App\Support\ClassTimetableLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassTimetableDeepLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_timetable_from_alert_includes_day_and_session(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Quran',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $startsAt = now()->addDay()->setTime(18, 30);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Nazra Class',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'meet_link' => 'https://meet.google.com/demo',
            'status' => 'scheduled',
        ]);

        $day = $session->starts_at->timezone(config('app.timezone'))->format('Y-m-d');
        $expected = '/student/schedule?day='.$day.'&session='.$session->id;

        $this->assertSame($expected, ClassTimetableLink::pathFor($student, $session));

        $student->notify(new ClassScheduledNotification($session));
        $alert = $student->notifications()->first();
        $this->assertSame($expected, $alert->data['action_url']);

        $this->actingAs($student)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('upcoming.0.action_url', $expected));

        $this->actingAs($student)
            ->post('/notifications/'.$alert->id.'/read?follow=1')
            ->assertRedirect($expected);
    }
}
