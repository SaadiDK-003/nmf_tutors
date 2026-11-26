<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\SessionAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class StudentMissedScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_schedule_marks_ended_class_as_missed(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Science',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->sync([$student->id]);

        $missed = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Science',
            'starts_at' => now()->subDay()->setTime(16, 0),
            'ends_at' => now()->subDay()->setTime(18, 0),
            'meet_link' => 'https://meet.google.com/missed',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $attended = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Science',
            'starts_at' => now()->subDays(3)->setTime(16, 0),
            'ends_at' => now()->subDays(3)->setTime(18, 0),
            'meet_link' => 'https://meet.google.com/present',
            'status' => 'completed',
            'session_kind' => 'proper',
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $attended->id,
            'student_id' => $student->id,
            'status' => 'present',
            'marked_by' => $teacher->id,
        ]);

        $this->actingAs($student)
            ->get('/student/schedule')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Student/Schedule', false)
                ->has('sessions', 2)
                ->where('sessions', function ($sessions) use ($missed, $attended) {
                    $byId = collect($sessions)->keyBy('id');

                    return $byId[$missed->id]['is_missed'] === true
                        && $byId[$attended->id]['is_missed'] === false
                        && $byId[$attended->id]['attendance_status'] === 'present';
                }));
    }
}
