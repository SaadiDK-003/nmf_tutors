<?php

namespace Database\Factories;

use App\Enums\AssistantAudience;
use App\Models\AssistantArticle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AssistantArticle>
 */
class AssistantArticleFactory extends Factory
{
    protected $model = AssistantArticle::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);

        return [
            'title' => rtrim($title, '.'),
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('###'),
            'category' => fake()->randomElement(['getting-started', 'classes', 'account', 'general']),
            'audience' => fake()->randomElement(AssistantAudience::cases()),
            'body' => fake()->paragraphs(3, true),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 50),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
