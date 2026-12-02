<?php

namespace App\Services\Payments;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * The payment provider couldn't be used (network error, outage, bad config).
 * Not a decline: thrown inside CheckoutService::pay()'s transaction, so the
 * transaction rolls back, the order stays pending, its keys stay reserved,
 * and the user can retry the same order.
 */
class PaymentProviderException extends RuntimeException
{
    public function render(): JsonResponse
    {
        report($this);   // the details go to the log, not to the browser

        return response()->json([
            'message' => 'The payment provider is not responding. Nothing was charged; please try again.',
            'code' => 'payment_provider_unavailable',
        ], 503);
    }
}
