<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StockPriceProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class StockPriceController extends Controller
{
     public function update(
        Request $request,
        StockPriceProcessor $processor
    ): JsonResponse {
        $validated = $request->validate([
            'symbol' => ['required', 'string', 'max:20'],
            'change' => ['required', 'numeric', 'not_in:0'],
            'chunk' => ['sometimes', 'integer', 'min:1', 'max:5000'],
        ]);

        try {
            $result = $processor->process(
                $validated['symbol'],
                (float) $validated['change'],
                (int) ($validated['chunk'] ?? 1000)
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        if ($result === null) {
            return response()->json([
                'message' => 'Stock not found.',
            ], 404);
        }

        return response()->json($result);
    }
}
