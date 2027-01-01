<?php
namespace App\Services;

use Illuminate\Support\Facades\Redis;

/**
 * Stage 4a: Hash
 *   stock:ids          Hash    symbol => stock_id
 *   price:{id}         String  السعر الحالي
 *   alerts:{id}:above  Hash    subscription_id => target_price   (greater_than)
 *   alerts:{id}:below  Hash    subscription_id => target_price   (less_than)
 */
class RedisAlertStore
{
    public function stockId(string $symbol): ?int
    {
        $id = Redis::hget('stock:ids', $symbol);

        return $id === null ? null : (int) $id;
    }

    public function price(int $stockId): ?float
    {
        $price = Redis::get("price:$stockId");

        return $price === null ? null : (float) $price;
    }

    public function setPrice(int $stockId, float $price): void
    {
        Redis::set("price:$stockId", $price);
    }

    /** أرقام الاشتراكات اللي السعر عدّى هدفها */
    public function matching(int $stockId, string $side, float $old, float $new): array
    {
        // الـ Hash مش مترتب: لازم نجيب الكل ونفلتر هنا  O(N)
        $all = Redis::hgetall("alerts:$stockId:$side");
        $ids = [];

        foreach ($all as $id => $target) {
            $target = (float) $target;

            $crossed = $side === 'above'
                ? $target >= $old && $target < $new
                : $target <= $old && $target > $new;

            if ($crossed) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    public function remove(int $stockId, string $side, array $ids): void
    {
        foreach (array_chunk($ids, 5000) as $chunk) {
            Redis::hdel("alerts:$stockId:$side", $chunk);
        }
    }
}
