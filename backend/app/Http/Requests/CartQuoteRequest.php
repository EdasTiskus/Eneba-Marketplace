<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/cart/quote: {"items": [{"offer_id": 12, "quantity": 2}]}.
 * Only ids and quantities are accepted. Any price the client sends is
 * ignored, because validated() only returns the fields listed here.
 */
class CartQuoteRequest extends FormRequest
{
    public const MAX_LINES = 20;

    public const MAX_QUANTITY = 10;

    public function authorize(): bool
    {
        return true;   // public: guests can have a cart too
    }

    public function rules(): array
    {
        return [
            'items' => ['present', 'array', 'max:'.self::MAX_LINES],
            'items.*.offer_id' => ['required', 'integer', 'min:1', 'distinct'],   // each offer once
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ];
    }
}
