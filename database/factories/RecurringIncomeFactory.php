<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\RecurringIncome;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecurringIncome>
 */
class RecurringIncomeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'service' => fake()->randomElement(['Redes sociales', 'Mantenimiento web', 'Administración', 'Marketing', 'Logos']),
            'amount' => fake()->randomFloat(2, 50, 2000),
            'recurrence' => fake()->randomElement(array_keys(RecurringIncome::recurrenceLabels())),
        ];
    }
}
