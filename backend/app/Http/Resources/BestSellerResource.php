<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** A product card plus how many keys it sold in the last 30 days. */
class BestSellerResource extends ProductSummaryResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'units_sold_30d' => (int) $this->units_sold,
        ];
    }
}
