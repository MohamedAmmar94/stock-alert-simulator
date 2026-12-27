<?php

namespace App\Console\Commands;


use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
class GenerateMarketData extends Command
{
    protected $signature = 'market:generate
        {--users=100000 : Number of users}
        {--stocks=100 : Number of stocks}
        {--subscriptions-per-user=2 : Subscriptions per user}
        {--chunk=2000 : Insert batch size}';

    protected $description = 'Generate synthetic market data';

    public function handle(): int
    {
        $usersCount = (int) $this->option('users');
        $stocksCount = (int) $this->option('stocks');
        $subscriptionsPerUser = (int) $this->option('subscriptions-per-user');
        $chunkSize = (int) $this->option('chunk');

        if (
            $usersCount < 1 ||
            $stocksCount < 1 ||
            $subscriptionsPerUser < 1 ||
            $chunkSize < 1
        ) {
            $this->error('All options must be positive integers.');

            return self::FAILURE;
        }

        if (
            DB::table('users')->exists() ||
            DB::table('stocks')->exists() ||
            DB::table('subscriptions')->exists()
        ) {
            $this->error(
                'Database already contains data. Use a clean database first.'
            );

            return self::FAILURE;
        }

        $this->info('Starting market data generation...');

        $stockPrices = $this->generateStocks($stocksCount, $chunkSize);

        $this->generateUsers($usersCount, $chunkSize);

        $this->generateSubscriptions(
            $stockPrices,
            $subscriptionsPerUser,
            $chunkSize
        );

        $this->newLine(2);
        $this->info('Market data generated successfully!');

        $this->table(
            ['Table', 'Records'],
            [
                ['Stocks', DB::table('stocks')->count()],
                ['Users', DB::table('users')->count()],
                ['Subscriptions', DB::table('subscriptions')->count()],
            ]
        );

        return self::SUCCESS;
    }

    private function generateStocks(
        int $count,
        int $chunkSize
    ): array {
        $this->info("Generating {$count} stocks...");

        $now = now();
        $prices = [];

        for ($start = 1; $start <= $count; $start += $chunkSize) {
            $rows = [];

            $end = min($start + $chunkSize - 1, $count);

            for ($i = $start; $i <= $end; $i++) {
                // Price in cents: $10.00 to $1000.00
                $priceCents = random_int(1000, 100000);

                $rows[] = [
                    'symbol' => sprintf('STOCK%05d', $i),
                    'name' => "Stock {$i}",
                    'current_price' => $this->formatCents($priceCents),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('stocks')->insert($rows);

            unset($rows);
        }

        $stockRows = DB::table('stocks')
            ->select(['id', 'current_price'])
            ->get();

        foreach ($stockRows as $stock) {
            $prices[$stock->id] = (int) round(
                (float) $stock->current_price * 100
            );
        }

        $this->info('Stocks generated.');

        return $prices;
    }

    private function generateUsers(
        int $count,
        int $chunkSize
    ): void {
        $this->info("Generating {$count} users...");

        $now = now();
        $runId = (string) Str::uuid();
        $password = Hash::make('password');
        $counter = 1;

        for ($start = 1; $start <= $count; $start += $chunkSize) {
            $rows = [];

            $end = min($start + $chunkSize - 1, $count);

            for ($i = $start; $i <= $end; $i++) {
                $rows[] = [
                    'name' => "User {$i}",

                    'email' => "user_{$runId}_{$counter}@example.test",

                    'email_verified_at' => null,

                    'password' => $password,

                    'remember_token' => null,

                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $counter++;
            }

            DB::table('users')->insert($rows);

            unset($rows);

            $this->output->write('.');
        }

        $this->newLine();
        $this->info('Users generated.');
    }

    private function generateSubscriptions(
        array $stockPrices,
        int $perUser,
        int $chunkSize
    ): void {
        $this->info('Generating subscriptions...');

        $stockIds = array_keys($stockPrices);

        $now = now();

        DB::table('users')
            ->select('id')
            ->orderBy('id')
            ->chunkById($chunkSize, function ($users) use (
                $stockIds,
                $stockPrices,
                $perUser,
                $now
            ) {
                $rows = [];

                foreach ($users as $user) {
                    for ($i = 0; $i < $perUser; $i++) {
                        $stockId = $stockIds[
                            random_int(0, count($stockIds) - 1)
                        ];

                        $currentPrice = $stockPrices[$stockId];

                        $greaterThan = random_int(0, 1) === 1;

                        $offset = random_int(1, 2000);

                        $targetPrice = $greaterThan
                            ? $currentPrice + $offset
                            : max(1, $currentPrice - $offset);

                        $rows[] = [
                            'user_id' => $user->id,

                            'stock_id' => $stockId,

                            'operator' => $greaterThan
                                ? 'greater_than'
                                : 'less_than',

                            'target_price' => $this->formatCents(
                                $targetPrice
                            ),

                            'triggered_at' => null,

                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                DB::table('subscriptions')->insert($rows);

                unset($rows);

                $this->output->write('.');
            });

        $this->newLine();
        $this->info('Subscriptions generated.');
    }

    private function formatCents(int $cents): string
    {
        return sprintf(
            '%d.%04d',
            intdiv($cents, 100),
            ($cents % 100) * 100
        );
    }
}