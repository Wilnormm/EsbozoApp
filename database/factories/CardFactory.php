<?php

namespace Database\Factories;

use App\Models\BoardColumn;
use App\Models\Card;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Card>
 */
class CardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'board_column_id' => BoardColumn::factory(),
            'client_id' => null,
            'service' => null,
            'title' => fake()->sentence(3),
            'description' => null,
            'order_date' => null,
            'delivery_date' => null,
            'completed_at' => null,
            'position' => 0,
        ];
    }
}
