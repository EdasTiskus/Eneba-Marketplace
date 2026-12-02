<?php

namespace App\Services\Checkout;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * The user already has CheckoutService::MAX_PENDING_ORDERS unpaid orders that
 * still hold keys. Stops one account from reserving the shop's whole stock
 * (each pending order blocks its keys for 15 minutes).
 */
class TooManyPendingOrdersException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(sprintf(
            'You already have %d unpaid orders holding keys. Pay one of them under "Your orders", or wait until their reservations expire (at most %d minutes).',
            CheckoutService::MAX_PENDING_ORDERS,
            CheckoutService::RESERVATION_MINUTES,
        ));
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => 'too_many_pending_orders',
        ], 429);   // 429 Too Many Requests: try again later
    }
}
