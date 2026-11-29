<?php

namespace Database\Factories;

use App\Models\AssistantMemory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssistantMemory>
 */
class AssistantMemoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'category' => fake()->randomElement(['general', 'preference', 'project', 'client']),
            'content' => fake()->paragraph(),
            'is_pinned' => false,
        ];
    }

    public function pinned(): static
    {
        return $this->state(fn () => ['is_pinned' => true]);
    }
}
