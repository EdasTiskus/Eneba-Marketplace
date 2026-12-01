<?php

namespace App\Services\Checkout;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** The order can't be paid (anymore): its reservation expired, or it already failed. */
class OrderNotPayableException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct(match ($reason) {
            'reservation_expired' => 'Your reservation expired and the keys were released. Please check out again.',
            'payment_failed' => 'This order\'s payment already failed. Please check out again.',
            default => 'This order can no longer be paid.',
        });
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->reason], 409);
    }
}
