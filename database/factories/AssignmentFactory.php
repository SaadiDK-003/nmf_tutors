<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teacher_id' => User::factory()->teacher(),
            'course_id' => null,
            'class_session_id' => null,
            'student_ids' => null,
            'title' => fake()->sentence(4),
            'instructions' => fake()->paragraph(),
            'subject' => null,
            'attachment_path' => null,
            'original_filename' => null,
            'due_at' => now()->addWeek(),
            'status' => 'published',
        ];
    }
}
