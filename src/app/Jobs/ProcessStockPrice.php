<?php
namespace App\Jobs;

use App\Services\StockPriceProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class ProcessStockPrice implements ShouldQueue
{
    use Queueable;
    public $tries   = 1;
    public $timeout = 60;
    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $symbol,
        public float $change,
        public float $queuedAt
    ) {}
    /**
     * Execute the job.
     */
    public function handle(StockPriceProcessor $processor): void
    {
        $startedAt = microtime(true);

        $result = $processor->process($this->symbol, $this->change);

        if ($result === null) {
            return;
        }

        $finishedAt = microtime(true); // بعد الـ commit

        DB::table('job_metrics')->insert([
            'queued_at'     => $this->queuedAt,
            'finished_at'   => $finishedAt,
            'wait_ms'       => ($startedAt - $this->queuedAt) * 1000,
            'processing_ms' => $result['processing_ms'],
            'total_ms'      => ($finishedAt - $this->queuedAt) * 1000,
            'matched'       => $result['matched_subscriptions'],
        ]);
    }
}
