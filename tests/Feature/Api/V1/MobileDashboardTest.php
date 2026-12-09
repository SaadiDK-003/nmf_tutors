<?php

namespace Tests\Feature\Api\V1;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_schedule_return_student_sessions(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Mobile Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $live = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Live Now',
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addMinutes(40),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/live-now',
            'meet_is_demo' => true,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Later',
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHour(),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/later',
            'meet_is_demo' => true,
        ]);

        Sanctum::actingAs($student);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('courses.0.title', 'Mobile Course')
            ->assertJsonPath('upcoming_sessions.0.id', $live->id)
            ->assertJsonPath('upcoming_sessions.0.can_join', true)
            ->assertJsonMissingPath('upcoming_sessions.0.meet_link');

        $this->getJson('/api/v1/schedule')
            ->assertOk()
            ->assertJsonCount(2, 'sessions');
    }

    public function test_join_records_attendance_and_returns_meet_url(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Join Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Joinable',
            'starts_at' => now()->subMinutes(2),
            'ends_at' => now()->addMinutes(50),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/joinable',
            'meet_is_demo' => true,
        ]);

        Sanctum::actingAs($student);

        $this->postJson('/api/v1/sessions/'.$session->id.'/join')
            ->assertOk()
            ->assertJsonPath('can_join', true)
            ->assertJsonPath('meet_url', 'https://meet.google.com/joinable');

        $this->assertDatabaseHas('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
        ]);
    }

    public function test_join_too_early_does_not_leak_meet_url(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Early Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Too Early',
            'starts_at' => now()->addHours(2),
            'ends_at' => now()->addHours(3),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/secret',
            'meet_is_demo' => true,
        ]);

        Sanctum::actingAs($student);

        $this->postJson('/api/v1/sessions/'.$session->id.'/join')
            ->assertUnprocessable()
            ->assertJsonPath('can_join', false)
            ->assertJsonPath('join_status', 'too_early')
            ->assertJsonPath('meet_url', null);

        $this->assertDatabaseMissing('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
        ]);
    }

    public function test_notifications_endpoint_returns_buckets(): void
    {
        $student = User::factory()->student()->create();
        Sanctum::actingAs($student);

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonStructure(['upcoming', 'missed', 'other', 'unread_count']);
    }
}
