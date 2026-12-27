<?php

namespace Database\Factories;

use App\Models\Stock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stock>
 */
class StockFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'symbol' => fake()->unique()->lexify('????'),
            'name' => fake()->company(),
            'current_price' => fake()->randomFloat(
                4,
                10,
                1000
            ),
        ];
    }
}
