<?php

namespace Database\Factories;

use App\Models\Gold;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gold>
 */
class GoldFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'price' => fake()->numberBetween(500_000, 2_000_000_000),
            'weight' => fake()->numberBetween(1, 1000),
            'unit' => fake()->randomElement(['gram', 'kilogram', 'ounce']),
            'merek' => fake()->randomElement(['Antam', 'UBS', 'Galeri24']),
            'keterangan' => fake()->sentence(),
        ];
    }
}
