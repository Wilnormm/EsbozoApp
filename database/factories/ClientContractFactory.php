<?php

namespace Database\Factories;

use App\Models\ClientContract;
use App\Models\ContractFolder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientContract>
 */
class ClientContractFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'folder_id' => ContractFolder::factory(),
            'user_id' => null,
            'original_name' => fake()->word().'.pdf',
            'path' => 'client-contracts/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1000, 500000),
        ];
    }
}
