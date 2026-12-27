<?php

namespace Database\Factories;

use App\Models\Stock;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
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
            'stock_id' => Stock::factory(),

            'operator' => fake()->randomElement([
                'greater_than',
                'less_than',
            ]),

            'target_price' => fake()->randomFloat(
                4,
                10,
                1000
            ),

            'triggered_at' => null,
        ];
    }
}
