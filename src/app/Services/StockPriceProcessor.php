<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class StockPriceProcessor
{
    public function process(string $symbol, float $change, int $chunkSize = 1000): ?array
    {
        $startedAt = hrtime(true);

        $result = DB::transaction(function () use ($symbol, $change) {
            $stock = DB::table('stocks')
                ->where('symbol', $symbol)
                ->lockForUpdate()
                ->first();

            if (! $stock) {
                return null;
            }

            $oldPrice = (float) $stock->current_price;
            $newPrice = round($oldPrice + $change, 4);

            if ($newPrice <= 0) {
                throw new \InvalidArgumentException('New price must be greater than zero.');
            }

            // بالـ microseconds: القيمة دي بتميّز الصفوف اللي التحديث ده بالذات علّمها
            $now     = now()->format('Y-m-d H:i:s.u');
            $matched = 0;

            if ($newPrice !== $oldPrice) {
                $goingUp  = $newPrice > $oldPrice;
                $operator = $goingUp ? 'greater_than' : 'less_than';

                // 1) علّم كل المطابقين مرة واحدة
                $matched = DB::table('subscriptions')
                    ->where('stock_id', $stock->id)
                    ->where('operator', $operator)
                    ->whereNull('triggered_at')
                    ->where('target_price', $goingUp ? '>=' : '<=', $oldPrice)
                    ->where('target_price', $goingUp ? '<' : '>', $newPrice)
                    ->update(['triggered_at' => $now, 'updated_at' => $now]);

                // 2) اعمل الإشعارات من نفس الصفوف، من غير ما الداتا تعدّي على PHP
                if ($matched > 0) {
                    DB::table('fake_notifications')->insertUsing(
                        [
                            'subscription_id', 'user_id', 'stock_id',
                            'triggered_price', 'delivered_at', 'created_at', 'updated_at',
                        ],
                        DB::table('subscriptions')
                            ->select('id', 'user_id', 'stock_id')
                            ->selectRaw('?, ?, ?, ?', [$newPrice, $now, $now, $now])
                            ->where('stock_id', $stock->id)
                            ->where('operator', $operator)
                            ->where('triggered_at', $now)
                    );
                }
            }

            DB::table('stocks')
                ->where('id', $stock->id)
                ->update(['current_price' => $newPrice, 'updated_at' => $now]);

            return [
                'symbol'                => $symbol,
                'old_price'             => $oldPrice,
                'new_price'             => $newPrice,
                'matched_subscriptions' => $matched,
                'fake_notifications'    => $matched,
            ];
        }, 3);

        if ($result === null) {
            return null;
        }

        $result['processing_ms'] = round((hrtime(true) - $startedAt) / 1_000_000, 2);

        return $result;
    }
    // public function process(
    //     string $symbol,
    //     float $change,
    //     int $chunkSize = 1000
    // ): ?array {
    //     $startedAt = hrtime(true);
    //     $result = DB::transaction(function () use (
    //         $symbol,
    //         $change,
    //         $chunkSize
    //     ) {
    //         // Lock this stock row to prevent simultaneous updates
    //         // from reading and changing the same old price.
    //         $stock = DB::table('stocks')
    //             ->where('symbol', $symbol)
    //             ->lockForUpdate()
    //             ->first();

    //         if (!$stock) {
    //             return null;
    //         }

    //         $oldPrice = (float) $stock->current_price;
    //         $newPrice = $oldPrice + $change;

    //         if ($newPrice <= 0) {
    //             throw new \InvalidArgumentException(
    //                 'New price must be greater than zero.'
    //             );
    //         }

    //         $now = now();
    //         $matchedCount = 0;

    //         $subscriptions = DB::table('subscriptions')
    //             ->where('stock_id', $stock->id)
    //             ->whereNull('triggered_at')
    //             ->where(function ($query) use ($oldPrice, $newPrice) {
    //                 if ($newPrice > $oldPrice) {
    //                     $query
    //                         ->where('operator', 'greater_than')
    //                         ->where('target_price', '>=', $oldPrice)
    //                         ->where('target_price', '<', $newPrice);
    //                 } else {
    //                     $query
    //                         ->where('operator', 'less_than')
    //                         ->where('target_price', '<=', $oldPrice)
    //                         ->where('target_price', '>', $newPrice);
    //                 }
    //             });

    //         $subscriptions->chunkById(
    //             $chunkSize,
    //             function ($rows) use (
    //                 $now,
    //                 &$matchedCount,
    //                 $stock,
    //                 $newPrice
    //             ) {
    //                 $ids = $rows->pluck('id');

    //                 DB::table('subscriptions')
    //                     ->whereIn('id', $ids)
    //                     ->whereNull('triggered_at')
    //                     ->update([
    //                         'triggered_at' => $now,
    //                         'updated_at' => $now,
    //                     ]);

    //                 $notifications = [];

    //                 foreach ($rows as $subscription) {
    //                     $notifications[] = [
    //                         'subscription_id' => $subscription->id,
    //                         'user_id' => $subscription->user_id,
    //                         'stock_id' => $stock->id,
    //                         'triggered_price' => $newPrice,
    //                         'delivered_at' => $now,
    //                         'created_at' => $now,
    //                         'updated_at' => $now,
    //                     ];
    //                 }

    //                 if ($notifications !== []) {
    //                     DB::table('fake_notifications')
    //                         ->insert($notifications);
    //                 }

    //                 $matchedCount += count($notifications);
    //             }
    //         );

    //         DB::table('stocks')
    //             ->where('id', $stock->id)
    //             ->update([
    //                 'current_price' => $newPrice,
    //                 'updated_at' => $now,
    //             ]);

    //         return [
    //             'symbol' => $symbol,
    //             'old_price' => $oldPrice,
    //             'new_price' => $newPrice,
    //             'matched_subscriptions' => $matchedCount,
    //             'fake_notifications' => $matchedCount,
    //         ];
    //     });

    //     if ($result === null) {
    //         return null;
    //     }

    //     $result['processing_ms'] = round(
    //         (hrtime(true) - $startedAt) / 1_000_000,
    //         2
    //     );

    //     return $result;
    // }
}
