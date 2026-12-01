<?php

namespace App\Services\Checkout;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Not enough sellable keys for one or more lines. The whole order is refused
 * (all-or-nothing), and the response lists exactly which offers are short so
 * the frontend can tell the user what to remove or reduce.
 */
class InsufficientStockException extends RuntimeException
{
    /** @param  list<array{offer_id: int, requested: int, available: int}>  $problems */
    public function __construct(public readonly array $problems)
    {
        parent::__construct('Some items are no longer available in the requested quantity.');
    }

    // Laravel calls render() automatically when this exception reaches the
    // framework, so controllers don't need try/catch for it.
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => 'insufficient_stock',
            'problems' => $this->problems,
        ], 409);   // 409 Conflict: the request clashes with the current state
    }
}
