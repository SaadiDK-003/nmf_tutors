<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseSplitTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_split_course_assigning_students_not_already_on_subject(): void
    {
        $admin = User::factory()->admin()->create();
        $amina = User::factory()->teacher()->create(['name' => 'Amina Teacher']);
        $sarah = User::factory()->teacher()->create(['name' => 'Sarah Teacher']);

        $omar = User::factory()->student()->create(['name' => 'Omar']);
        $jamal = User::factory()->student()->create(['name' => 'Jamal']);
        $sana = User::factory()->student()->create(['name' => 'Sana']);

        $source = Course::query()->create([
            'title' => 'English',
            'description' => 'Shared subject',
            'teacher_id' => $amina->id,
        ]);
        $source->students()->sync([$omar->id]);

        $this->actingAs($admin)
            ->post('/admin/courses/'.$source->id.'/split', [
                'teacher_id' => $sarah->id,
                'student_ids' => [$jamal->id, $sana->id],
            ])
            ->assertRedirect('/admin/courses');

        $source->refresh()->load('students');
        $sarahCourse = Course::query()
            ->where('title', 'English')
            ->where('teacher_id', $sarah->id)
            ->with('students')
            ->firstOrFail();

        $this->assertSame($amina->id, $source->teacher_id);
        $this->assertEqualsCanonicalizing([$omar->id], $source->students->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$jamal->id, $sana->id], $sarahCourse->students->pluck('id')->all());
        $this->assertSame('Shared subject', $sarahCourse->description);
    }

    public function test_split_rejects_students_already_on_subject_and_same_teacher(): void
    {
        $admin = User::factory()->admin()->create();
        $amina = User::factory()->teacher()->create();
        $sarah = User::factory()->teacher()->create();
        $omar = User::factory()->student()->create(['name' => 'Omar']);
        $jamal = User::factory()->student()->create(['name' => 'Jamal']);

        $source = Course::query()->create([
            'title' => 'English',
            'teacher_id' => $amina->id,
        ]);
        $source->students()->sync([$omar->id]);

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->post('/admin/courses/'.$source->id.'/split', [
                'teacher_id' => $amina->id,
                'student_ids' => [$jamal->id],
            ])
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors('teacher_id');

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->post('/admin/courses/'.$source->id.'/split', [
                'teacher_id' => $sarah->id,
                'student_ids' => [],
            ])
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors('student_ids');

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->post('/admin/courses/'.$source->id.'/split', [
                'teacher_id' => $sarah->id,
                'student_ids' => [$omar->id],
            ])
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors('student_ids');

        $this->assertSame(1, Course::query()->where('title', 'English')->count());
        $this->assertEqualsCanonicalizing([$omar->id], $source->fresh()->students()->pluck('users.id')->all());
    }

    public function test_split_rejects_when_target_teacher_already_has_same_title(): void
    {
        $admin = User::factory()->admin()->create();
        $amina = User::factory()->teacher()->create();
        $sarah = User::factory()->teacher()->create();
        $omar = User::factory()->student()->create();
        $jamal = User::factory()->student()->create();
        $sana = User::factory()->student()->create();

        $source = Course::query()->create([
            'title' => 'English',
            'teacher_id' => $amina->id,
        ]);
        $source->students()->sync([$omar->id]);

        Course::query()->create([
            'title' => 'English',
            'teacher_id' => $sarah->id,
        ])->students()->sync([$jamal->id]);

        $this->actingAs($admin)
            ->from('/admin/courses')
            ->post('/admin/courses/'.$source->id.'/split', [
                'teacher_id' => $sarah->id,
                'student_ids' => [$sana->id],
            ])
            ->assertRedirect('/admin/courses')
            ->assertSessionHasErrors('teacher_id');
    }
}
