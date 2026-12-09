<?php

namespace Tests\Feature\Api\V1;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileAssignmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_list_show_and_submit_assignment(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Assignment Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $assignment = Assignment::factory()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'status' => 'published',
            'title' => 'Mobile Homework',
        ]);

        Sanctum::actingAs($student);

        $this->getJson('/api/v1/assignments')
            ->assertOk()
            ->assertJsonPath('assignments.0.id', $assignment->id)
            ->assertJsonPath('assignments.0.can_submit', true);

        $this->getJson('/api/v1/assignments/'.$assignment->id)
            ->assertOk()
            ->assertJsonPath('assignment.title', 'Mobile Homework');

        $this->postJson('/api/v1/assignments/'.$assignment->id.'/submit', [
            'notes' => 'Done on mobile',
            'file' => UploadedFile::fake()->create('work.pdf', 20, 'application/pdf'),
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Submission saved.')
            ->assertJsonPath('submission.status', 'submitted');

        $this->assertDatabaseHas('assignment_submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'notes' => 'Done on mobile',
        ]);
    }

    public function test_submit_requires_notes_or_file(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Empty Submit Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $assignment = Assignment::factory()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'status' => 'published',
        ]);

        Sanctum::actingAs($student);

        $this->postJson('/api/v1/assignments/'.$assignment->id.'/submit', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['notes']);
    }
}
