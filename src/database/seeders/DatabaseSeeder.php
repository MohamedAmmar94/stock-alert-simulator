<?php

namespace Database\Seeders;

use App\Models\Stock;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        $stocks = Stock::insert([
            [
                'symbol' => 'AAPL',
                'name' => 'Apple',
                'current_price' => 189.5000,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'symbol' => 'GOOG',
                'name' => 'Google',
                'current_price' => 175.2000,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'symbol' => 'MSFT',
                'name' => 'Microsoft',
                'current_price' => 420.1000,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
        $userIds = User::factory()
            ->count(100)
            ->create()
            ->pluck('id')
            ->all();
        $stockIds = Stock::pluck('id')->all();

        Subscription::factory()
            ->count(500)
            ->state(fn () => [
                'user_id' => fake()->randomElement($userIds),
                'stock_id' => fake()->randomElement($stockIds),
            ])
            ->create();
    }
}
