<?php

namespace Database\Factories;

use App\Models\Card;
use App\Models\CardTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CardTask>
 */
class CardTaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'card_id' => Card::factory(),
            'description' => fake()->sentence(4),
            'is_done' => false,
            'position' => 0,
        ];
    }
}
