<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseWeeklySchedule;
use App\Models\User;
use App\Notifications\CourseScheduleSetNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseScheduleAlertFollowTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_schedule_alert_follow_opens_timetable_not_dashboard(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Saad Demo Course',
            'teacher_id' => $teacher->id,
        ]);

        $schedule = CourseWeeklySchedule::query()->create([
            'course_id' => $course->id,
            'days_of_week' => ['mon', 'fri'],
            'time_slots' => [
                ['day' => 'mon', 'start' => '16:00', 'end' => '18:00'],
                ['day' => 'fri', 'start' => '16:00', 'end' => '17:45'],
            ],
            'start_time' => '16:00',
            'end_time' => '18:00',
            'effective_from' => now()->toDateString(),
            'is_active' => true,
        ]);

        $teacher->notify(new CourseScheduleSetNotification($course, $schedule));

        $alert = $teacher->notifications()->firstOrFail();
        $alert->forceFill([
            'data' => array_merge($alert->data, [
                'action_url' => '/dashboard',
                'action_label' => 'Open dashboard',
            ]),
        ])->save();

        $this->actingAs($teacher)
            ->post('/notifications/'.$alert->id.'/read?follow=1')
            ->assertRedirect('/teacher/sessions');
    }
}
