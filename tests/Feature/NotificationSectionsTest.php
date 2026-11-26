<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Notifications\ClassScheduledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_alerts_split_upcoming_and_missed_classes(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Quran',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $upcoming = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Future class',
            'starts_at' => now()->addDay()->setTime(10, 0),
            'ends_at' => now()->addDay()->setTime(11, 0),
            'meet_link' => 'https://meet.google.com/future',
            'status' => 'scheduled',
        ]);

        $missed = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Past class',
            'starts_at' => now()->subDay()->setTime(10, 0),
            'ends_at' => now()->subDay()->setTime(11, 0),
            'meet_link' => 'https://meet.google.com/past',
            'status' => 'scheduled',
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $missed->id,
            'student_id' => $student->id,
            'status' => 'absent',
            'marked_by' => $teacher->id,
        ]);

        $student->notify(new ClassScheduledNotification($upcoming));
        $student->notify(new ClassScheduledNotification($missed));

        $this->actingAs($student)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->has('upcoming', 1)
                ->has('missed', 1)
                ->where('upcoming.0.title', 'Class scheduled')
                ->where('missed.0.title', 'Missed class')
                ->where('missed.0.is_missed', true)
                ->where('missed.0.join_url', null));
    }

    public function test_past_timetable_class_appears_in_missed_only_when_marked_absent(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Quran Foundations',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $unmarked = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Week 1 Live Class',
            'starts_at' => now()->subDays(4)->setTime(21, 0),
            'ends_at' => now()->subDays(4)->setTime(22, 0),
            'meet_link' => 'https://meet.google.com/old',
            'status' => 'scheduled',
        ]);

        $absent = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Week 2 Absent Class',
            'starts_at' => now()->subDays(2)->setTime(21, 0),
            'ends_at' => now()->subDays(2)->setTime(22, 0),
            'meet_link' => 'https://meet.google.com/absent',
            'status' => 'scheduled',
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $absent->id,
            'student_id' => $student->id,
            'status' => 'absent',
            'marked_by' => $teacher->id,
        ]);

        $this->actingAs($student)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->has('missed', 1)
                ->where('missed.0.title', 'Missed class')
                ->where('missed.0.from_timetable', true)
                ->where('missed.0.class_session_id', $absent->id)
                ->where('missed.0.body', fn ($body) => str_contains($body, 'Week 2 Absent Class'))
                ->where('missed', fn ($rows) => collect($rows)->every(
                    fn ($row) => (int) $row['class_session_id'] !== (int) $unmarked->id
                )));
    }

    public function test_teacher_does_not_see_synthetic_missed_for_past_classes(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Ayan Bashir Math classes',
            'teacher_id' => $teacher->id,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Ayan Bashir Math classes',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'meet_link' => 'https://meet.google.com/held',
            'status' => 'scheduled',
        ]);

        $this->actingAs($teacher)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->has('missed', 0));
    }

    public function test_unmarked_past_notification_is_not_missed_alert(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'English',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $past = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Adnan English IO classes',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'meet_link' => 'https://meet.google.com/english',
            'status' => 'scheduled',
        ]);

        $student->notify(new ClassScheduledNotification($past));

        $this->actingAs($student)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->has('missed', 0)
                ->has('other', 1)
                ->where('other.0.is_missed', false));
    }
}
