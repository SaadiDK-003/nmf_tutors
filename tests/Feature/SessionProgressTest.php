<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\SessionAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SessionProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_progress_index_lists_past_sessions_before_upcoming(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Progress Course',
            'teacher_id' => $teacher->id,
        ]);

        $past = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Past Class',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/past',
            'meet_is_demo' => true,
        ]);

        $upcoming = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Upcoming Class',
            'starts_at' => now()->addDays(30),
            'ends_at' => now()->addDays(30)->addHour(),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/upcoming',
            'meet_is_demo' => true,
        ]);

        $this->actingAs($teacher)
            ->get('/progress')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Progress/Index', false)
                ->where('sessions.0.id', $past->id)
                ->where('sessions.1.id', $upcoming->id)
                ->where('sessions.0.ends_at', $past->fresh()->ends_at->toIso8601String())
                ->where('filterDefaults.when', 'past'));
    }

    public function test_progress_index_includes_attendance_status_counts(): void
    {
        $teacher = User::factory()->teacher()->create();
        $presentStudent = User::factory()->student()->create();
        $absentStudent = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Attendance Summary Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach([$presentStudent->id, $absentStudent->id]);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Mixed Attendance',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/mixed',
            'meet_is_demo' => true,
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $presentStudent->id,
            'status' => 'present',
            'joined_at' => now()->subHours(2)->addMinutes(5),
        ]);
        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $absentStudent->id,
            'status' => 'absent',
        ]);

        $this->actingAs($teacher)
            ->get('/progress')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Progress/Index', false)
                ->where('sessions.0.id', $session->id)
                ->where('sessions.0.present_count', 1)
                ->where('sessions.0.absent_count', 1)
                ->where('sessions.0.late_count', 0)
                ->where('sessions.0.excused_count', 0)
                ->where('sessions.0.attendances_count', 2));
    }

    public function test_teacher_can_save_lesson_progress_but_not_attendance(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Progress Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Week 2 Live Class',
            'starts_at' => now()->subHour(),
            'ends_at' => now(),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/demo',
            'meet_is_demo' => true,
        ]);

        $this->actingAs($teacher)
            ->get('/progress/'.$session->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Progress/Show', false)
                ->has('students', 1)
                ->where('canManage', true)
                ->where('canEditAttendance', false));

        $this->actingAs($teacher)
            ->put('/progress/'.$session->id, [
                'topic_covered' => 'Makharij basics',
                'lesson_summary' => 'Covered articulation points.',
                'tutor_feedback' => 'Student engaged well.',
                'status' => 'completed',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('class_sessions', [
            'id' => $session->id,
            'topic_covered' => 'Makharij basics',
            'status' => 'completed',
        ]);

        $this->actingAs($teacher)
            ->post('/progress/'.$session->id.'/attendance', [
                'attendances' => [
                    [
                        'student_id' => $student->id,
                        'status' => 'present',
                        'notes' => 'On time',
                    ],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'present',
        ]);
    }

    public function test_admin_can_save_student_attendance(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Progress Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Week 2 Live Class',
            'starts_at' => now()->subHour(),
            'ends_at' => now(),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/demo',
            'meet_is_demo' => true,
        ]);

        $this->actingAs($admin)
            ->get('/progress/'.$session->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canManage', true)
                ->where('canEditAttendance', true));

        $this->actingAs($admin)
            ->post('/progress/'.$session->id.'/attendance', [
                'attendances' => [
                    [
                        'student_id' => $student->id,
                        'status' => 'present',
                        'notes' => 'Admin correction',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'present',
            'marked_by' => $admin->id,
        ]);
    }

    public function test_teacher_cannot_cancel_session_via_progress_update(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Progress Course',
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Live Class',
            'starts_at' => now()->subHour(),
            'ends_at' => now(),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/demo',
            'meet_is_demo' => true,
        ]);

        $this->actingAs($teacher)
            ->from('/progress/'.$session->id)
            ->put('/progress/'.$session->id, [
                'topic_covered' => 'Attempted cancel',
                'status' => 'cancelled',
            ])
            ->assertRedirect('/progress/'.$session->id)
            ->assertSessionHasErrors('status');

        $this->assertSame('scheduled', $session->fresh()->status);
    }

    public function test_student_progress_payload_omits_classmate_emails(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create(['email' => 'self@example.com']);
        $classmate = User::factory()->student()->create(['email' => 'peer@example.com']);
        $course = Course::query()->create([
            'title' => 'Progress Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach([$student->id, $classmate->id]);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Shared Class',
            'starts_at' => now()->subHour(),
            'ends_at' => now(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/demo',
            'meet_is_demo' => true,
        ]);

        $this->actingAs($student)
            ->get('/progress/'.$session->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Progress/Show', false)
                ->has('students', 2)
                ->where('canManage', false)
                ->where('students', function ($students) {
                    foreach ($students as $row) {
                        if (array_key_exists('email', $row)) {
                            return false;
                        }
                    }

                    return true;
                }));
    }
}
