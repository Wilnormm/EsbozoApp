<?php

namespace Database\Factories;

use App\Models\Debt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Debt>
 */
class DebtFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(['deuda', 'credito']),
            'name' => fake()->company(),
            'description' => fake()->optional()->sentence(),
            'total_amount' => fake()->randomFloat(2, 100, 5000),
            'due_date' => fake()->optional()->dateTimeBetween('now', '+3 months')?->format('Y-m-d'),
            'created_by' => User::factory(),
        ];
    }

    public function deuda(): static
    {
        return $this->state(['type' => 'deuda']);
    }

    public function credito(): static
    {
        return $this->state(['type' => 'credito']);
    }
}
