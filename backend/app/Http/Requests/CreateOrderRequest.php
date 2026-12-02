<?php

namespace App\Http\Requests;

use App\Services\Checkout\CheckoutService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/orders
 *   Header: Idempotency-Key: <uuid>   (one per checkout attempt)
 *   Body:   {"items": [{"offer_id": 12, "quantity": 2}]}
 * Only ids and quantities: prices are taken from the database.
 */
class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // 'auth:sanctum' on the route already requires a user
    }

    /** Validate the header together with the body. */
    protected function prepareForValidation(): void
    {
        $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'uuid'],
            'items' => [
                'required', 'array', 'min:1', 'max:'.CartQuoteRequest::MAX_LINES,
                // A rule as a closure (like a lambda validator): the TOTAL
                // number of keys, over all lines, is capped per order.
                function (string $attribute, mixed $items, Closure $fail): void {
                    $total = array_sum(array_map(fn ($i) => is_array($i) ? (int) ($i['quantity'] ?? 0) : 0, (array) $items));
                    if ($total > CheckoutService::MAX_KEYS_PER_ORDER) {
                        $fail('An order can contain at most '.CheckoutService::MAX_KEYS_PER_ORDER.' keys.');
                    }
                },
            ],
            'items.*.offer_id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.CartQuoteRequest::MAX_QUANTITY],
        ];
    }

    public function messages(): array
    {
        return ['idempotency_key.required' => 'The Idempotency-Key header is required.'];
    }
}
