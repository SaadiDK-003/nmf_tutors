<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\MakeupRequest;
use App\Models\User;
use App\Notifications\MakeupClassRequestedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MakeupRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_request_makeup_for_missed_class(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Math',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->sync([$student->id]);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Math',
            'starts_at' => now()->subDays(2)->setTime(16, 0),
            'ends_at' => now()->subDays(2)->setTime(18, 0),
            'meet_link' => 'https://meet.google.com/past',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $this->actingAs($student)
            ->from('/student/schedule')
            ->post(route('student.sessions.makeup-request', $session))
            ->assertRedirect('/student/schedule')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('makeup_requests', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => MakeupRequest::STATUS_PENDING,
        ]);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $admin->id,
            'type' => MakeupClassRequestedNotification::class,
        ]);

        $this->actingAs($admin)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Notifications/Index', false)
                ->has('other', 1)
                ->where('other.0.type', 'makeup_requested')
                ->where('other.0.title', 'Makeup class requested')
                ->where('other.0.action_url', '/admin/sessions'));
    }

    public function test_student_cannot_request_makeup_for_future_class(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Math',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->sync([$student->id]);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Math',
            'starts_at' => now()->addDay()->setTime(16, 0),
            'ends_at' => now()->addDay()->setTime(18, 0),
            'meet_link' => 'https://meet.google.com/future',
            'status' => 'scheduled',
            'session_kind' => 'proper',
        ]);

        $this->actingAs($student)
            ->from('/student/schedule')
            ->post(route('student.sessions.makeup-request', $session))
            ->assertRedirect('/student/schedule')
            ->assertSessionHasErrors('session');
    }
}
