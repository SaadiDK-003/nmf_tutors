<?php

namespace Tests\Feature\Api\V1;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileTeacherApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_load_dashboard_and_schedule(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Teacher Course',
            'teacher_id' => $teacher->id,
        ]);
        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Live Class',
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addHour(),
            'status' => 'scheduled',
            'meet_link' => 'https://meet.google.com/teacher-test',
            'meet_is_demo' => true,
        ]);

        Sanctum::actingAs($teacher);

        $this->getJson('/api/v1/teacher/dashboard')
            ->assertOk()
            ->assertJsonPath('courses.0.title', 'Teacher Course')
            ->assertJsonPath('upcoming_sessions.0.title', 'Live Class');

        $this->getJson('/api/v1/teacher/schedule')
            ->assertOk()
            ->assertJsonPath('sessions.0.title', 'Live Class');
    }

    public function test_teacher_can_create_and_feedback_assignment(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Work Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        Sanctum::actingAs($teacher);

        $create = $this->postJson('/api/v1/teacher/assignments', [
            'title' => 'Essay 1',
            'instructions' => 'Write one page',
            'course_id' => $course->id,
            'due_at' => now()->addDays(3)->toIso8601String(),
            'status' => 'published',
            'student_ids' => [],
        ])->assertCreated();

        $assignmentId = $create->json('assignment.id');

        $assignment = Assignment::query()->findOrFail($assignmentId);
        $submission = AssignmentSubmission::query()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'notes' => 'My essay',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $this->getJson('/api/v1/teacher/assignments/'.$assignmentId)
            ->assertOk()
            ->assertJsonPath('assignment.title', 'Essay 1')
            ->assertJsonPath('submissions.0.id', $submission->id);

        $this->postJson('/api/v1/teacher/assignments/'.$assignmentId.'/submissions/'.$submission->id.'/feedback', [
            'feedback' => 'Nice work',
        ])->assertOk();

        $this->assertDatabaseHas('assignment_submissions', [
            'id' => $submission->id,
            'feedback' => 'Nice work',
            'status' => 'returned',
        ]);

        $this->postJson('/api/v1/teacher/assignments/'.$assignmentId.'/close')
            ->assertOk()
            ->assertJsonPath('assignment.status', 'closed');

        $this->assertDatabaseHas('assignments', [
            'id' => $assignmentId,
            'status' => 'closed',
        ]);

        $this->postJson('/api/v1/teacher/assignments/'.$assignmentId.'/reopen')
            ->assertOk()
            ->assertJsonPath('assignment.status', 'published');

        $this->assertDatabaseHas('assignments', [
            'id' => $assignmentId,
            'status' => 'published',
        ]);
    }

    public function test_student_cannot_access_teacher_api(): void
    {
        $student = User::factory()->student()->create();
        Sanctum::actingAs($student);

        $this->getJson('/api/v1/teacher/dashboard')->assertForbidden();
    }
}
