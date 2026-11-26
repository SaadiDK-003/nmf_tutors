<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Notifications\ClassRescheduledNotification;
use App\Services\EmailNotificationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClassSessionUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_reschedule_to_a_future_time(): void
    {
        Notification::fake();
        app(EmailNotificationSettings::class)->update([
            'teacher.class_rescheduled' => true,
        ]);

        $admin = User::factory()->admin()->create();
        [$teacher, $session] = $this->teacherWithSession();

        $starts = now()->addDays(3)->seconds(0);
        $ends = $starts->copy()->addHour();

        $this->actingAs($admin)
            ->put("/admin/sessions/{$session->id}", [
                'title' => 'Rescheduled class',
                'notes' => 'Moved',
                'starts_at' => $starts->format('Y-m-d\TH:i'),
                'ends_at' => $ends->format('Y-m-d\TH:i'),
                'meet_link' => 'https://meet.google.com/new-link',
                'status' => 'scheduled',
            ])
            ->assertRedirect();

        $session->refresh();
        $this->assertSame('Rescheduled class', $session->title);
        $this->assertSame('https://meet.google.com/new-link', $session->meet_link);
        $this->assertSame($starts->format('Y-m-d H:i'), $session->starts_at->format('Y-m-d H:i'));

        Notification::assertSentTo($teacher, ClassRescheduledNotification::class);
    }

    public function test_teacher_can_save_lesson_notes_but_not_change_times(): void
    {
        [$teacher, $session] = $this->teacherWithSession();
        $originalStarts = $session->starts_at->copy();

        $this->actingAs($teacher)
            ->put("/teacher/sessions/{$session->id}", [
                'notes' => 'Covered chapter 2',
                'topic_covered' => 'Fractions',
                'lesson_summary' => 'Students practiced.',
                'tutor_feedback' => 'Good effort',
                'status' => 'completed',
                'starts_at' => now()->addDays(9)->format('Y-m-d\TH:i'),
                'ends_at' => now()->addDays(9)->addHour()->format('Y-m-d\TH:i'),
                'meet_link' => 'https://meet.google.com/hacker',
            ])
            ->assertRedirect();

        $session->refresh();
        $this->assertSame('Covered chapter 2', $session->notes);
        $this->assertSame('Fractions', $session->topic_covered);
        $this->assertSame('completed', $session->status);
        $this->assertTrue($session->starts_at->equalTo($originalStarts));
        $this->assertSame('https://meet.google.com/old-link', $session->meet_link);
    }

    public function test_admin_cannot_reschedule_to_a_past_time(): void
    {
        $admin = User::factory()->admin()->create();
        [, $session] = $this->teacherWithSession();

        $this->actingAs($admin)
            ->from('/admin/sessions')
            ->put("/admin/sessions/{$session->id}", [
                'title' => $session->title,
                'notes' => null,
                'starts_at' => now()->subHours(2)->format('Y-m-d\TH:i'),
                'ends_at' => now()->subHour()->format('Y-m-d\TH:i'),
                'meet_link' => $session->meet_link,
                'status' => 'scheduled',
            ])
            ->assertRedirect('/admin/sessions')
            ->assertSessionHasErrors('starts_at');
    }

    public function test_admin_cannot_schedule_class_shorter_than_thirty_minutes(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Fiqh',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);

        $starts = now()->addDay()->seconds(0);

        $this->actingAs($admin)
            ->from('/admin/sessions')
            ->post('/admin/sessions', [
                'course_id' => $course->id,
                'title' => 'Too short',
                'notes' => null,
                'starts_at' => $starts->format('Y-m-d\TH:i'),
                'ends_at' => $starts->copy()->addMinutes(20)->format('Y-m-d\TH:i'),
                'meet_link' => 'https://meet.google.com/short-class',
                'session_kind' => 'proper',
            ])
            ->assertRedirect('/admin/sessions')
            ->assertSessionHasErrors('ends_at');
    }

    public function test_admin_can_schedule_thirty_minute_class(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Fiqh',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);

        $starts = now()->addDay()->seconds(0);

        $this->actingAs($admin)
            ->post('/admin/sessions', [
                'course_id' => $course->id,
                'title' => 'Half hour',
                'notes' => null,
                'starts_at' => $starts->format('Y-m-d\TH:i'),
                'ends_at' => $starts->copy()->addMinutes(30)->format('Y-m-d\TH:i'),
                'meet_link' => 'https://meet.google.com/half-hour',
                'session_kind' => 'proper',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('class_sessions', [
            'course_id' => $course->id,
            'title' => 'Half hour',
        ]);
    }

    /**
     * @return array{0: User, 1: ClassSession}
     */
    private function teacherWithSession(): array
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Fiqh',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);

        $starts = now()->addDays(2)->seconds(0);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Original',
            'starts_at' => $starts,
            'ends_at' => $starts->copy()->addHour(),
            'meet_link' => 'https://meet.google.com/old-link',
            'status' => 'scheduled',
        ]);

        return [$teacher, $session];
    }
}
