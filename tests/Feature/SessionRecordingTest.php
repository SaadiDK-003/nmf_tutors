<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\SessionRecording;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionRecordingTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_add_and_remove_session_recording(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Recording Course',
            'teacher_id' => $teacher->id,
        ]);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Week 1',
            'starts_at' => now()->subHour(),
            'ends_at' => now(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/demo',
            'meet_is_demo' => true,
        ]);

        $this->actingAs($teacher)
            ->post('/progress/'.$session->id.'/recordings', [
                'title' => 'Week 1 replay',
                'url' => 'https://example.com/recording-1',
            ])
            ->assertRedirect();

        $recording = SessionRecording::query()->firstOrFail();
        $this->assertSame('Week 1 replay', $recording->title);
        $this->assertSame($teacher->id, $recording->added_by);

        $this->actingAs($teacher)
            ->delete('/progress/'.$session->id.'/recordings/'.$recording->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('session_recordings', ['id' => $recording->id]);
    }

    public function test_student_cannot_add_recording(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Student Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);
        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Week 1',
            'starts_at' => now()->subHour(),
            'ends_at' => now(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/demo',
            'meet_is_demo' => true,
        ]);

        $this->actingAs($student)
            ->post('/progress/'.$session->id.'/recordings', [
                'title' => 'Nope',
                'url' => 'https://example.com/nope',
            ])
            ->assertForbidden();
    }
}
