<?php

namespace Database\Factories;

use App\Models\OutOfPocketExpense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OutOfPocketExpense>
 */
class OutOfPocketExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'concept' => fake()->randomElement(['Tarjeta de crédito', 'Servicio de luz', 'Servicio de internet', 'Adobe']),
            'amount' => fake()->randomFloat(2, 10, 500),
            'category' => fake()->randomElement(array_keys(OutOfPocketExpense::categorias())),
        ];
    }
}
