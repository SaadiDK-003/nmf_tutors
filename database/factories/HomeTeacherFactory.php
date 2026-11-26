<?php

namespace Database\Factories;

use App\Models\HomeTeacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HomeTeacher>
 */
class HomeTeacherFactory extends Factory
{
    protected $model = HomeTeacher::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'subjects' => fake()->randomElement(['Mathematics', 'Physics', 'Chemistry', 'English']),
            'qualifications' => fake()->sentence(),
            'experience' => fake()->paragraph(),
            'photo_path' => 'images/home/team/waleed-adnan.webp',
            'photo_disk' => HomeTeacher::DISK_PUBLIC_ROOT,
            'sort_order' => fake()->numberBetween(0, 20),
            'is_published' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['is_published' => false]);
    }
}
