<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use App\Support\PrivateFileStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateFileStorageSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_assignment_attachment_is_stored_privately_and_downloadable(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Private Files Course',
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($teacher)
            ->post('/assignments', [
                'title' => 'Private attachment homework',
                'instructions' => 'Read the PDF.',
                'course_id' => $course->id,
                'status' => 'published',
                'due_at' => now()->addDay()->toDateTimeString(),
                'attachment' => UploadedFile::fake()->create('brief.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();

        $assignment = Assignment::query()->firstOrFail();

        $this->assertNotNull($assignment->attachment_path);
        Storage::disk('local')->assertExists($assignment->attachment_path);
        Storage::disk('public')->assertMissing($assignment->attachment_path);

        $this->actingAs($teacher)
            ->get(route('assignments.attachment.download', $assignment))
            ->assertOk();

        $outsider = User::factory()->teacher()->create();
        $this->actingAs($outsider)
            ->get(route('assignments.attachment.download', $assignment))
            ->assertForbidden();
    }

    public function test_legacy_public_attachment_still_downloads_via_gated_route(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create();
        $course = Course::query()->create([
            'title' => 'Legacy Course',
            'teacher_id' => $teacher->id,
        ]);

        $path = 'assignments/legacy.pdf';
        Storage::disk('public')->put($path, 'legacy-bytes');

        $assignment = Assignment::query()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'title' => 'Legacy attachment',
            'instructions' => 'Old file',
            'status' => 'published',
            'due_at' => now()->addDay(),
            'attachment_path' => $path,
            'original_filename' => 'legacy.pdf',
        ]);

        $this->assertSame('public', PrivateFileStorage::diskFor($path));

        $this->actingAs($teacher)
            ->get(route('assignments.attachment.download', $assignment))
            ->assertOk();
    }
}
