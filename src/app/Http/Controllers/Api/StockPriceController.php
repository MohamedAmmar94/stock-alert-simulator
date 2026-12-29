<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessStockPrice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockPriceController extends Controller
{
    public function update(
        Request $request,

    ): JsonResponse {
        $data = $request->validate([
            'symbol' => ['required', 'string', 'max:20'],
            'change' => ['required', 'numeric', 'not_in:0'],
        ]);

        ProcessStockPrice::dispatch($data['symbol'], (float) $data['change'], microtime(true))
            ->onConnection('redis')
            ->onQueue('prices-' . (crc32($data['symbol']) % 4));

        return response()->json(['queued' => true], 202);
    }
    //  public function update(
    //     Request $request,
    //     StockPriceProcessor $processor
    // ): JsonResponse {
    //     $validated = $request->validate([
    //         'symbol' => ['required', 'string', 'max:20'],
    //         'change' => ['required', 'numeric', 'not_in:0'],
    //         'chunk' => ['sometimes', 'integer', 'min:1', 'max:5000'],
    //     ]);

    //     try {
    //         $result = $processor->process(
    //             $validated['symbol'],
    //             (float) $validated['change'],
    //             (int) ($validated['chunk'] ?? 1000)
    //         );
    //     } catch (InvalidArgumentException $exception) {
    //         return response()->json([
    //             'message' => $exception->getMessage(),
    //         ], 422);
    //     }

    //     if ($result === null) {
    //         return response()->json([
    //             'message' => 'Stock not found.',
    //         ], 404);
    //     }

    //     return response()->json($result);
    // }
}
