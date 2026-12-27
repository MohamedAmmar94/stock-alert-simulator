<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Services\StockPriceProcessor;

use Illuminate\Support\Facades\DB;
class SimulateStockPriceUpdate extends Command
{
    protected $signature = 'market:update-price
        {symbol : Stock symbol}
        {--change=25.00 : Amount added to or subtracted from current price}
        {--chunk=1000 : Processing batch size}';

    protected $description = 'Simulate a stock price update and trigger matching subscriptions';

    public function handle(): int
    {
        $symbol = $this->argument('symbol');
        $change = (float) $this->option('change');
        $chunkSize = (int) $this->option('chunk');

        if ($change == 0 || $chunkSize < 1) {
            $this->error('Change must not be zero and chunk must be positive.');
            return self::FAILURE;
        }

       try {
            $result = $processor->process(
                $symbol,
                $change,
                $chunkSize
            );
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
        if ($result === null) {
            $this->error("Stock {$symbol} not found.");
            return self::FAILURE;
        }
        $this->newLine();
        $this->info('Update completed.');

        $this->table(
            ['Metric', 'Value'],
            [
                ['Old price', $result['old_price']],
                ['New price', $result['new_price']],
                ['Matched subscriptions', $result['matched_subscriptions']],
                ['Fake notifications', $result['fake_notifications']],
                ['Processing time (ms)', $result['processing_ms']],
            ]
        );

        return self::SUCCESS;
    }
}