<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Product page: everything on the card plus description and the seller offers.
 */
class ProductDetailResource extends ProductSummaryResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'offers' => OfferResource::collection($this->offers),
        ];
    }
}
