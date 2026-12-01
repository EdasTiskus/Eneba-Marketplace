<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An order as the buyer sees it. Key codes are included ONLY when the order
 * is paid and the keys were loaded (detail and pay endpoints, never the list).
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // A pending order whose reservation ran out is effectively expired,
        // even though no job has updated it yet (there's no cron on Render free).
        $status = $this->status === OrderStatus::Pending && $this->reserved_until->isPast()
            ? OrderStatus::Expired
            : $this->status;
        $showKeys = $status === OrderStatus::Paid;

        return [
            'id' => $this->id,
            'status' => $status->value,
            'total_cents' => $this->total_cents,
            'currency' => $this->currency,
            'created_at' => $this->created_at->toIso8601String(),
            'reserved_until' => $status === OrderStatus::Pending ? $this->reserved_until->toIso8601String() : null,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'failure_reason' => $this->failure_reason,
            'items' => $this->items->map(fn ($item) => [
                'product_title' => $item->product_title,
                'product_slug' => $item->relationLoaded('product') ? $item->product->slug : null,
                'seller_name' => $item->seller_name,
                'unit_price_cents' => $item->unit_price_cents,
                'quantity' => $item->quantity,
                'line_total_cents' => $item->unit_price_cents * $item->quantity,
                // Decrypted here (model 'encrypted' cast) and only for paid orders.
                'keys' => $showKeys && $item->relationLoaded('keys')
                    ? $item->keys->sortBy('id')->pluck('code')->values()
                    : null,
            ]),
        ];
    }
}
