<?php

namespace Database\Factories;

use App\Models\Debt;
use App\Models\DebtPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DebtPayment>
 */
class DebtPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'debt_id' => Debt::factory(),
            'amount' => fake()->randomFloat(2, 20, 500),
            'payment_date' => fake()->dateTimeBetween('-2 months', 'now')->format('Y-m-d'),
            'notes' => null,
        ];
    }
}
