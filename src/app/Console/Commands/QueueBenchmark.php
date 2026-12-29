<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class QueueBenchmark extends Command
{
    protected $signature   = 'benchmark:queue {action : clear, pending or report}';
    protected $description = 'Helpers for the queued benchmark';

    public function handle(): int
    {
        $action = $this->argument('action');
        $queues = ['prices-0', 'prices-1', 'prices-2', 'prices-3'];

        if ($action === 'clear') {
            foreach ($queues as $queue) {
                Queue::connection('redis')->clear($queue);
            }
            DB::table('job_metrics')->truncate();
            DB::table('failed_jobs')->truncate();
        } elseif ($action === 'pending') {
            $this->line((string) array_sum(array_map(
                fn($q) => Queue::connection('redis')->size($q), $queues
            )));
        } else {
            $this->report();
        }

        return self::SUCCESS;
    }

    private function report(): void
    {
        $rows = DB::table('job_metrics')->get();

        foreach (['processing_ms', 'wait_ms', 'total_ms'] as $column) {
            $values = $rows->pluck($column)->sort()->values();
            $n      = $values->count();
            if ($n === 0) {
                continue;
            }
            $p = fn(float $q) => $values[(int) ceil($q * $n) - 1];

            $this->line(sprintf(
                '%s......: avg=%.2fms med=%.2fms p(95)=%.2fms p(99)=%.2fms max=%.2fms',
                $column, $values->avg(), $p(0.5), $p(0.95), $p(0.99), $values->last()
            ));
        }

        $seconds = $rows->max('finished_at') - $rows->min('queued_at');

        $this->line('matched_total......: ' . $rows->sum('matched'));
        $this->line(sprintf('done_rps......: %.1f', $seconds > 0 ? $rows->count() / $seconds : 0));
        $this->line('jobs_done......: ' . $rows->count());
        $this->line('failed_jobs......: ' . DB::table('failed_jobs')->count());
    }
}
