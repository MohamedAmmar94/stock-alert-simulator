<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;


class ResetBenchmarkData extends Command
{
protected $signature = 'benchmark:reset';
    protected $description = 'Reset notifications, triggered_at and prices';

    public function handle(): int
    {
        $stockIds = DB::table('stocks')->where('symbol', 'LIKE', 'BENCH_____')->pluck('id');

        if ($stockIds->count() !== 5000) {
            $this->error("Expected 5000 benchmark stocks, found {$stockIds->count()}.");

            return self::FAILURE;
        }

        DB::transaction(function () use ($stockIds) {
            DB::table('fake_notifications')->whereIn('stock_id', $stockIds)->delete();

            // المتنفذين بس، بدل ما نعدّل 5 مليون صف كل مرة
            DB::table('subscriptions')
                ->whereIn('stock_id', $stockIds)
                ->whereNotNull('triggered_at')
                ->update(['triggered_at' => null, 'updated_at' => now()]);

            DB::table('stocks')
                ->whereIn('id', $stockIds)
                ->update(['current_price' => 100, 'updated_at' => now()]);
        });

        $total = DB::table('subscriptions')->whereIn('stock_id', $stockIds)->count();
        $pending = DB::table('subscriptions')->whereIn('stock_id', $stockIds)->whereNull('triggered_at')->count();
        $notifications = DB::table('fake_notifications')->whereIn('stock_id', $stockIds)->count();

        $this->info("Subscriptions: $total | pending: $pending | notifications: $notifications");

        if ($total !== 5_000_000 || $pending !== $total || $notifications !== 0) {
            $this->error('Benchmark reset validation failed.');

            return self::FAILURE;
        }

        $this->info('Benchmark reset completed successfully.');

        return self::SUCCESS;
    }
}
