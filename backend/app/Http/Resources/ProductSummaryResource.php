<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Product as shown on a catalog card. Explicit field list: nothing from the
 * model reaches the API unless it's listed here.
 *
 * @mixin Product
 */
class ProductSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // price_cents = cheapest active offer with sellable keys (null = out of stock).
        $price = $this->price_cents !== null ? (int) $this->price_cents : null;

        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'platform' => ['slug' => $this->platform->slug, 'name' => $this->platform->name],
            'region' => ['code' => $this->region->code, 'name' => $this->region->name],
            'cover_image_url' => $this->cover_image_url,
            'release_date' => $this->release_date?->toDateString(),
            'list_price_cents' => $this->list_price_cents,
            'price_cents' => $price,
            'discount_percent' => $price !== null && $price < $this->list_price_cents
                ? (int) round(($this->list_price_cents - $price) * 100 / $this->list_price_cents)
                : null,
            'in_stock' => $price !== null,
            'offers_count' => (int) $this->offers_count,
        ];
    }
}
