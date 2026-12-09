<?php

namespace Tests\Feature\Api\V1;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\LearningResource;
use App\Models\SessionAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileProgressResourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_progress_show_only_includes_own_attendance(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Progress Mobile',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach([$student->id, $other->id]);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Progress Session',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'status' => 'completed',
            'topic_covered' => 'Fractions',
            'lesson_summary' => 'Reviewed halves',
            'tutor_feedback' => 'Good effort',
            'meet_link' => 'https://meet.google.com/progress',
            'meet_is_demo' => true,
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'present',
            'notes' => 'mine',
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $other->id,
            'status' => 'absent',
            'notes' => 'secret',
        ]);

        Sanctum::actingAs($student);

        $response = $this->getJson('/api/v1/progress/'.$session->id)
            ->assertOk()
            ->assertJsonPath('my_attendance.status', 'present')
            ->assertJsonPath('session.topic_covered', 'Fractions');

        $response->assertJsonMissing(['secret']);
        $this->assertArrayNotHasKey('students', $response->json());
    }

    public function test_resources_index_lists_visible_published_items(): void
    {
        $student = User::factory()->student()->create();
        LearningResource::factory()->create([
            'title' => 'Visible worksheet',
            'visibility' => 'all_students',
            'is_published' => true,
        ]);
        LearningResource::factory()->create([
            'title' => 'Hidden draft',
            'visibility' => 'all_students',
            'is_published' => false,
        ]);

        Sanctum::actingAs($student);

        $this->getJson('/api/v1/resources')
            ->assertOk()
            ->assertJsonPath('resources.0.title', 'Visible worksheet')
            ->assertJsonCount(1, 'resources');
    }
}
