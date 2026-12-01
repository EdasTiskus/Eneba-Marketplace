<?php

namespace App\Http\Resources;

use App\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One seller's offer on the product page. Exposes the stock COUNT only:
 * keys themselves are never part of the catalog API.
 *
 * @mixin Offer
 */
class OfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,                 // what the cart will reference
            'price_cents' => $this->price_cents,
            'stock' => (int) $this->stock,
            'in_stock' => $this->stock > 0,
            'seller' => [
                'slug' => $this->seller->slug,
                'name' => $this->seller->name,
                'rating' => (float) $this->seller->rating,
                'completed_sales' => $this->seller->completed_sales,
            ],
        ];
    }
}
