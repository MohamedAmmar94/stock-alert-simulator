<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class WarmAlertCache extends Command
{
    protected $signature   = 'benchmark:warm {--triggered : رجّع المتنفذين بس (قبل benchmark:reset)}';
    protected $description = 'Load stocks and subscriptions from MySQL into Redis';

    public function handle(): int
    {
        DB::disableQueryLog();
        $onlyTriggered = (bool) $this->option('triggered');

        foreach (DB::table('stocks')->get(['id', 'symbol']) as $stock) {
            Redis::hset('stock:ids', $stock->symbol, $stock->id); //hash select
            Redis::set("price:{$stock->id}", '100.0000');         // سعر بداية الاختبار

            if (! $onlyTriggered) {
                Redis::del("alerts:{$stock->id}:above", "alerts:{$stock->id}:below");
            }
        }

        $total = 0;

        DB::table('subscriptions')
            ->select('id', 'stock_id', 'operator', 'target_price')
            ->when($onlyTriggered, fn($q) => $q->whereNotNull('triggered_at'), fn($q) => $q->whereNull('triggered_at'))
            ->chunkById(5000, function ($rows) use (&$total) {
                $hashes = [];
                foreach ($rows as $row) {
                    $side                                              = $row->operator === 'greater_than' ? 'above' : 'below';
                    $hashes["alerts:{$row->stock_id}:$side"][$row->id] = $row->target_price;
                }

                Redis::pipeline(function ($pipe) use ($hashes) {
                    foreach ($hashes as $key => $fields) {
                        $pipe->hmset($key, $fields);
                    }
                });

                $total += count($rows);
                if ($total % 500_000 === 0) {
                    $this->info("$total");
                }
            });

        $this->info("Loaded $total subscriptions into Redis.");

        return self::SUCCESS;
    }
}
