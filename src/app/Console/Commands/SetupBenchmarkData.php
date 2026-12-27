<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SetupBenchmarkData extends Command
{
  protected $signature = 'benchmark:setup';
    protected $description = 'Create 500k users, 5000 benchmark stocks and 5M subscriptions (safe to re-run)';

    private const USERS = 500_000;
    private const STOCKS = 5_000;
    private const CHUNK = 5_000;

    public function handle(): int
    {
        DB::disableQueryLog();

        // 1) كمّل عدد اليوزرز الناقص بس
        $existing = DB::table('users')->count();
        $password = Hash::make('password');
//insert Users =>500.000
        for ($from = $existing + 1; $from <= self::USERS; $from += self::CHUNK) {
            $now = now();
            $rows = [];
            for ($n = $from; $n <= min($from + self::CHUNK - 1, self::USERS); $n++) {
                $rows[] = [
                    'name' => "Bench User $n", 'email' => "bench$n@test.local",
                    'password' => $password, 'created_at' => $now, 'updated_at' => $now,
                ];
            }
            DB::table('users')->insert($rows);
        }

        $userIds = DB::table('users')->orderBy('id')->limit(self::USERS)->pluck('id')->all();

        // 2) الأسهم والاشتراكات: transaction لكل سهم، فلو وقف في النص شغّله تاني
        $next = 0;

        for ($i = 1; $i <= self::STOCKS; $i++) {
            $symbol = sprintf('BENCH%05d', $i);
            $count = $i === 1 ? 570_000 : ($i <= 100 ? 20_000 : 500);
            $first = $next;
            $next += $count;

            $stockId = DB::table('stocks')->where('symbol', $symbol)->value('id');

            if ($stockId) {
                $found = DB::table('subscriptions')->where('stock_id', $stockId)->count();
                if ($found === $count) {
                    continue;
                }
                if ($found > 0) {
                    $this->error("$symbol has $found subscriptions, expected $count.");

                    return self::FAILURE;
                }
            }

            DB::transaction(function () use (&$stockId, $symbol, $i, $count, $first, $userIds) {
                $now = now();

                $stockId ??= DB::table('stocks')->insertGetId([
                    'symbol' => $symbol, 'name' => "Benchmark Stock $i",
                    'current_price' => 100, 'created_at' => $now, 'updated_at' => $now,
                ]);

                $half = $count / 2;
                $rows = [];

                for ($s = 0; $s < $count; $s++) {
                    $up = $s % 2 === 0;
                    $offset = 50 * (intdiv($s, 2) + 0.5) / $half; // موزعين على 50 دولار

                    $rows[] = [
                        'user_id' => $userIds[($first + $s) % self::USERS],
                        'stock_id' => $stockId,
                        'operator' => $up ? 'greater_than' : 'less_than',
                        'target_price' => round($up ? 100 + $offset : 100 - $offset, 4),
                        'triggered_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    if (count($rows) === self::CHUNK) {
                        DB::table('subscriptions')->insert($rows);
                        $rows = [];
                    }
                }

                if ($rows) {
                    DB::table('subscriptions')->insert($rows);
                }
            });

            if ($i % 100 === 0 || $i === 1) {
                $this->info("$i / " . self::STOCKS);
            }
        }

        $this->info('Benchmark setup completed.');

        return self::SUCCESS;
    }
}
