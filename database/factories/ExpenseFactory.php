<?php

namespace Database\Factories;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'concept' => fake()->randomElement([
                'Renta de oficina', 'Software y licencias', 'Servicios (luz/internet)',
                'Freelancers', 'Marketing', 'Equipo de cómputo', 'Papelería',
            ]),
            'category' => fake()->randomElement(array_keys(Expense::categorias())),
            'amount' => fake()->randomFloat(2, 50, 5000),
            'provider' => fake()->company(),
            'payment_method' => fake()->randomElement(array_keys(Expense::metodosPagoLabels())),
            'status' => fake()->randomElement(array_keys(Expense::estadosLabels())),
            'date' => fake()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
