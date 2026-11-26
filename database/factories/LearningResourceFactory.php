<?php

namespace Database\Factories;

use App\Models\LearningResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningResource>
 */
class LearningResourceFactory extends Factory
{
    protected $model = LearningResource::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uploaded_by' => User::factory()->admin(),
            'course_id' => null,
            'title' => fake()->sentence(3),
            'type' => fake()->randomElement(['worksheet', 'notes', 'reference']),
            'subject' => fake()->randomElement(['Qur’an', 'Tajweed', 'Arabic']),
            'description' => fake()->sentence(),
            'file_path' => 'resources/demo.pdf',
            'original_filename' => 'demo.pdf',
            'visibility' => 'all_students',
            'is_published' => true,
        ];
    }
}
