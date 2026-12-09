<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Support\UploadLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AssignmentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_assignment_and_student_can_submit(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Tajweed Practice',
            'teacher_id' => $teacher->id,
            'description' => 'Weekly practice',
        ]);
        $course->students()->attach($student->id);

        $this->actingAs($teacher)
            ->post('/assignments', [
                'title' => 'Recite Surah Al-Fatiha',
                'instructions' => 'Record or upload your practice notes.',
                'course_id' => $course->id,
                'status' => 'published',
                'due_at' => now()->addDays(3)->toDateTimeString(),
                'attachment' => UploadedFile::fake()->create('brief.pdf', 40, 'application/pdf'),
            ])
            ->assertRedirect();

        $assignment = Assignment::query()->firstOrFail();
        $this->assertSame($teacher->id, $assignment->teacher_id);

        $this->actingAs($student)
            ->get('/assignments')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assignments/Index', false)
                ->has('assignments', 1));

        $this->actingAs($student)
            ->post('/assignments/'.$assignment->id.'/submit', [
                'notes' => 'Completed tonight.',
                'file' => UploadedFile::fake()->create('work.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect('/assignments/'.$assignment->id);

        $this->assertDatabaseHas('assignment_submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => 'submitted',
        ]);

        $submissionId = $assignment->submissions()->firstOrFail()->id;

        $this->actingAs($teacher)
            ->post('/assignments/'.$assignment->id.'/submissions/'.$submissionId.'/feedback', [
                'feedback' => 'Excellent clarity. Keep practicing.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('assignment_submissions', [
            'id' => $submissionId,
            'status' => 'returned',
            'feedback' => 'Excellent clarity. Keep practicing.',
        ]);
    }

    public function test_student_cannot_see_unrelated_assignment(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Private Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($other->id);

        $assignment = Assignment::factory()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'status' => 'published',
        ]);

        $this->actingAs($student)
            ->get('/assignments/'.$assignment->id)
            ->assertForbidden();
    }

    public function test_assignment_requires_a_deadline(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Qur’an Memorization',
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($teacher)
            ->from('/assignments')
            ->post('/assignments', [
                'title' => 'Memorize Ayat al-Kursi',
                'instructions' => 'Recite from memory.',
                'course_id' => $course->id,
                'status' => 'published',
            ])
            ->assertRedirect('/assignments')
            ->assertSessionHasErrors('due_at');

        $this->assertDatabaseCount('assignments', 0);
    }

    public function test_student_sees_overdue_until_they_submit(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Website Development',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $assignment = Assignment::factory()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'status' => 'published',
            'due_at' => now()->subDay(),
        ]);

        $this->actingAs($student)
            ->get('/assignments')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assignments/Index', false)
                ->where('assignments.0.is_overdue', true));

        $this->actingAs($student)
            ->post('/assignments/'.$assignment->id.'/submit', [
                'notes' => 'Submitted after the deadline.',
            ])
            ->assertRedirect('/assignments/'.$assignment->id);

        $this->actingAs($student)
            ->get('/assignments/'.$assignment->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assignments/Show', false)
                ->where('assignment.is_overdue', false)
                ->where('assignment.is_past_due', true)
                ->where('mySubmission.is_late', true));
    }

    public function test_teacher_can_close_assignment_to_lock_student_updates(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Website Development',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $assignment = Assignment::factory()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'status' => 'published',
            'due_at' => now()->addDays(2),
        ]);

        $this->actingAs($student)
            ->post('/assignments/'.$assignment->id.'/submit', [
                'notes' => 'First version.',
            ])
            ->assertRedirect('/assignments/'.$assignment->id);

        $this->actingAs($teacher)
            ->post('/assignments/'.$assignment->id.'/close')
            ->assertRedirect('/assignments/'.$assignment->id);

        $this->assertDatabaseHas('assignments', [
            'id' => $assignment->id,
            'status' => 'closed',
        ]);

        $this->actingAs($student)
            ->get('/assignments/'.$assignment->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assignments/Show', false)
                ->where('assignment.status', 'closed')
                ->where('assignment.can_submit', false));

        $this->actingAs($student)
            ->post('/assignments/'.$assignment->id.'/submit', [
                'notes' => 'Trying again after close.',
            ])
            ->assertStatus(422);

        $this->actingAs($teacher)
            ->post('/assignments/'.$assignment->id.'/reopen')
            ->assertRedirect('/assignments/'.$assignment->id);

        $this->assertDatabaseHas('assignments', [
            'id' => $assignment->id,
            'status' => 'published',
        ]);
    }

    public function test_updating_an_on_time_submission_does_not_mark_it_late(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Website Development',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $assignment = Assignment::factory()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'status' => 'published',
            'due_at' => now()->addDay(),
        ]);

        $this->travel(-2)->hours();

        $this->actingAs($student)
            ->post('/assignments/'.$assignment->id.'/submit', [
                'notes' => 'On time.',
            ])
            ->assertRedirect('/assignments/'.$assignment->id);

        $this->travelBack();
        $this->travel(2)->days();

        $this->actingAs($student)
            ->post('/assignments/'.$assignment->id.'/submit', [
                'notes' => 'Edited after the deadline.',
            ])
            ->assertRedirect('/assignments/'.$assignment->id);

        $this->actingAs($student)
            ->get('/assignments/'.$assignment->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assignments/Show', false)
                ->where('assignment.is_overdue', false)
                ->where('mySubmission.is_late', false)
                ->where('mySubmission.notes', 'Edited after the deadline.'));
    }

    public function test_updating_with_only_a_file_preserves_existing_notes(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Website Development',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $assignment = Assignment::factory()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'status' => 'published',
            'due_at' => now()->addDay(),
        ]);

        $this->actingAs($student)
            ->post('/assignments/'.$assignment->id.'/submit', [
                'notes' => 'Keep these notes.',
            ])
            ->assertRedirect('/assignments/'.$assignment->id);

        $this->actingAs($student)
            ->post('/assignments/'.$assignment->id.'/submit', [
                'file' => UploadedFile::fake()->create('revision.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect('/assignments/'.$assignment->id);

        $this->assertDatabaseHas('assignment_submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'notes' => 'Keep these notes.',
        ]);
    }

    public function test_assignment_requires_a_course(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->from('/assignments')
            ->post('/assignments', [
                'title' => 'No course homework',
                'instructions' => 'Should fail.',
                'status' => 'published',
                'due_at' => now()->addDay()->toDateTimeString(),
            ])
            ->assertRedirect('/assignments')
            ->assertSessionHasErrors('course_id');

        $this->assertDatabaseCount('assignments', 0);
    }

    public function test_assignment_can_be_created_without_instructions(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Quiet Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $this->actingAs($teacher)
            ->post('/assignments', [
                'title' => 'No instructions needed',
                'course_id' => $course->id,
                'status' => 'published',
                'due_at' => now()->addDays(2)->toDateTimeString(),
            ])
            ->assertRedirect();

        $assignment = Assignment::query()->firstOrFail();
        $this->assertNull($assignment->instructions);

        $this->actingAs($student)
            ->get('/assignments/'.$assignment->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assignments/Show', false)
                ->where('assignment.title', 'No instructions needed')
                ->where('assignment.instructions', null));
    }

    public function test_subset_of_students_hides_assignment_from_other_enrolled_students(): void
    {
        $teacher = User::factory()->teacher()->create();
        $included = User::factory()->student()->create(['name' => 'Included Student']);
        $excluded = User::factory()->student()->create(['name' => 'Excluded Student']);
        $course = Course::query()->create([
            'title' => 'Demo Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach([$included->id, $excluded->id]);

        $this->actingAs($teacher)
            ->post('/assignments', [
                'title' => 'Only for Included',
                'instructions' => 'Private subset.',
                'course_id' => $course->id,
                'student_ids' => [$included->id],
                'status' => 'published',
                'due_at' => now()->addDays(2)->toDateTimeString(),
            ])
            ->assertRedirect();

        $assignment = Assignment::query()->firstOrFail();
        $this->assertSame([$included->id], $assignment->targetedStudentIds());

        $this->actingAs($included)
            ->get('/assignments/'.$assignment->id)
            ->assertOk();

        $this->actingAs($excluded)
            ->get('/assignments/'.$assignment->id)
            ->assertForbidden();

        $this->actingAs($excluded)
            ->get('/assignments')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assignments/Index', false)
                ->has('assignments', 0));
    }

    public function test_class_session_must_belong_to_selected_course(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Course A',
            'teacher_id' => $teacher->id,
        ]);
        $otherCourse = Course::query()->create([
            'title' => 'Course B',
            'teacher_id' => $teacher->id,
        ]);
        $foreignSession = ClassSession::query()->create([
            'course_id' => $otherCourse->id,
            'teacher_id' => $teacher->id,
            'title' => 'Course B',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'meet_link' => 'https://meet.google.com/demo',
            'status' => 'scheduled',
        ]);

        $this->actingAs($teacher)
            ->from('/assignments')
            ->post('/assignments', [
                'title' => 'Mismatched session',
                'instructions' => 'Should fail.',
                'course_id' => $course->id,
                'class_session_id' => $foreignSession->id,
                'status' => 'published',
                'due_at' => now()->addDays(2)->toDateTimeString(),
            ])
            ->assertRedirect('/assignments')
            ->assertSessionHasErrors('class_session_id');

        $this->assertDatabaseCount('assignments', 0);
    }

    public function test_teacher_cannot_create_assignment_for_another_teachers_course(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();
        $foreignCourse = Course::query()->create([
            'title' => 'Other Teacher Course',
            'teacher_id' => $otherTeacher->id,
        ]);

        $this->actingAs($teacher)
            ->from('/assignments')
            ->post('/assignments', [
                'title' => 'Cross-course homework',
                'instructions' => 'Should fail.',
                'course_id' => $foreignCourse->id,
                'status' => 'published',
                'due_at' => now()->addDay()->toDateTimeString(),
            ])
            ->assertRedirect('/assignments')
            ->assertSessionHasErrors('course_id');

        $this->assertDatabaseCount('assignments', 0);
    }

    public function test_oversized_submission_file_shows_friendly_size_message(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Friendly Upload Errors',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $assignment = Assignment::factory()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'status' => 'published',
            'due_at' => now()->addDay(),
        ]);

        $this->actingAs($student)
            ->from('/assignments/'.$assignment->id)
            ->post('/assignments/'.$assignment->id.'/submit', [
                'file' => UploadedFile::fake()->create('huge-work.pdf', UploadLimits::documentMaxKb() + 1024, 'application/pdf'),
            ])
            ->assertRedirect('/assignments/'.$assignment->id)
            ->assertSessionHasErrors([
                'file' => 'This file is too large. Please choose a file smaller than '.UploadLimits::formatKilobytes(UploadLimits::documentMaxKb()).'.',
            ]);
    }
}
