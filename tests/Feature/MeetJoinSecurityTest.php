<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MeetJoinSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_schedule_never_exposes_raw_meet_link(): void
    {
        [$student, $session] = $this->studentWithSession(
            startsAt: now()->addDay(),
            meetLink: 'https://meet.google.com/secret-room-xyz',
        );

        $this->actingAs($student)
            ->get('/student/schedule')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Schedule', false)
                ->has('sessions', 1)
                ->where('sessions.0.id', $session->id)
                ->where('sessions.0.has_meet', true)
                ->where('sessions.0.can_join', false)
                ->missing('sessions.0.meet_link')
                ->where('sessions.0.join_url', route('sessions.join', $session))
                ->missing('sessions.0.meet_code'));
    }

    public function test_student_cannot_join_before_window(): void
    {
        [$student, $session] = $this->studentWithSession(
            startsAt: now()->addHour(),
            meetLink: 'https://meet.google.com/secret-room-xyz',
        );

        $this->actingAs($student)
            ->get(route('sessions.join', $session))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_student_can_join_within_window(): void
    {
        [$student, $session] = $this->studentWithSession(
            startsAt: now()->addMinutes(5),
            meetLink: 'https://meet.google.com/secret-room-xyz',
        );

        $this->actingAs($student)
            ->get(route('sessions.join', $session))
            ->assertRedirect('https://meet.google.com/secret-room-xyz');
    }

    public function test_outsider_cannot_join(): void
    {
        [, $session] = $this->studentWithSession(
            startsAt: now()->addMinutes(5),
            meetLink: 'https://meet.google.com/secret-room-xyz',
        );
        $outsider = User::factory()->student()->create();

        $this->actingAs($outsider)
            ->get(route('sessions.join', $session))
            ->assertForbidden();
    }

    public function test_teacher_cannot_join_before_window(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Tajweed',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Early access',
            'starts_at' => now()->addHours(3),
            'ends_at' => now()->addHours(4),
            'meet_link' => 'https://meet.google.com/teacher-room',
            'status' => 'scheduled',
        ]);

        $this->actingAs($teacher)
            ->from('/dashboard')
            ->get(route('sessions.join', $session))
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');

        $this->assertNull($session->fresh()->teacher_joined_at);
    }

    public function test_join_rejects_non_google_meet_urls(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Tajweed',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Phish link',
            'starts_at' => now()->addMinutes(5),
            'ends_at' => now()->addHour(),
            'meet_link' => 'https://evil.example/phish',
            'status' => 'scheduled',
        ]);

        $this->actingAs($teacher)
            ->from('/dashboard')
            ->get(route('sessions.join', $session))
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');
    }

    /**
     * @return array{0: User, 1: ClassSession}
     */
    private function studentWithSession($startsAt, string $meetLink): array
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Quran',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Practice',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'meet_link' => $meetLink,
            'meet_is_demo' => true,
            'status' => 'scheduled',
        ]);

        return [$student, $session];
    }
}
