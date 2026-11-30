<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'name', 'rating', 'completed_sales'])]
class Seller extends Model
{
    protected function casts(): array
    {
        return [
            'rating' => 'decimal:1',        // returned as a string like "4.8" (exact, no float rounding)
            'completed_sales' => 'integer',
        ];
    }

    /** @return HasMany<Offer, $this> */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }
}
