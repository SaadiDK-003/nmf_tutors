<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassSessionConflictTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_schedule_overlapping_class_for_teacher(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Quran',
            'teacher_id' => $teacher->id,
        ]);

        $starts = now()->addDays(2)->setTime(10, 0)->seconds(0);
        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Existing',
            'starts_at' => $starts,
            'ends_at' => $starts->copy()->addHour(),
            'meet_link' => 'https://meet.google.com/existing',
            'status' => 'scheduled',
        ]);

        $this->actingAs($admin)
            ->from('/admin/sessions')
            ->post('/admin/sessions', [
                'course_id' => $course->id,
                'title' => 'Clash',
                'notes' => null,
                'starts_at' => $starts->copy()->addMinutes(30)->format('Y-m-d\TH:i'),
                'ends_at' => $starts->copy()->addHours(2)->format('Y-m-d\TH:i'),
                'meet_link' => 'https://meet.google.com/clash',
                'session_kind' => 'proper',
            ])
            ->assertRedirect('/admin/sessions')
            ->assertSessionHasErrors('starts_at');
    }

    public function test_non_overlapping_same_day_classes_are_allowed(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $quran = Course::query()->create(['title' => 'Quran', 'teacher_id' => $teacher->id]);
        $math = Course::query()->create(['title' => 'Mathematics', 'teacher_id' => $teacher->id]);

        $day = now()->addDays(2)->startOfDay();
        ClassSession::query()->create([
            'course_id' => $quran->id,
            'teacher_id' => $teacher->id,
            'title' => 'Nazra',
            'starts_at' => $day->copy()->setTime(10, 0),
            'ends_at' => $day->copy()->setTime(11, 0),
            'meet_link' => 'https://meet.google.com/a',
            'status' => 'scheduled',
        ]);

        $this->actingAs($admin)
            ->post('/admin/sessions', [
                'course_id' => $math->id,
                'title' => 'Fractions',
                'notes' => null,
                'starts_at' => $day->copy()->setTime(12, 0)->format('Y-m-d\TH:i'),
                'ends_at' => $day->copy()->setTime(13, 0)->format('Y-m-d\TH:i'),
                'meet_link' => 'https://meet.google.com/fractions',
                'session_kind' => 'proper',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('class_sessions', ['title' => 'Fractions']);
    }

    public function test_admin_cannot_overlap_teacher_across_different_courses(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $web = Course::query()->create(['title' => 'Website Development', 'teacher_id' => $teacher->id]);
        $math = Course::query()->create(['title' => 'Mathematics Advance', 'teacher_id' => $teacher->id]);

        $starts = now()->addDays(3)->setTime(19, 0)->seconds(0);
        ClassSession::query()->create([
            'course_id' => $web->id,
            'teacher_id' => $teacher->id,
            'title' => 'Website Development',
            'starts_at' => $starts,
            'ends_at' => $starts->copy()->addHour(),
            'meet_link' => 'https://meet.google.com/web-live',
            'status' => 'scheduled',
        ]);

        $this->actingAs($admin)
            ->from('/admin/sessions')
            ->post('/admin/sessions', [
                'course_id' => $math->id,
                'title' => 'Math clash',
                'notes' => null,
                'starts_at' => $starts->copy()->addMinutes(30)->format('Y-m-d\TH:i'),
                'ends_at' => $starts->copy()->addHours(2)->format('Y-m-d\TH:i'),
                'meet_link' => 'https://meet.google.com/math-clash',
                'session_kind' => 'proper',
            ])
            ->assertRedirect('/admin/sessions')
            ->assertSessionHasErrors('starts_at');

        $this->assertDatabaseMissing('class_sessions', ['title' => 'Math clash']);
    }
}
