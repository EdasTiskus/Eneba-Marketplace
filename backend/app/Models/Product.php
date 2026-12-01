<?php

namespace App\Models;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// One sellable listing: game + platform + region (see docs/ARCHITECTURE.md).
// The current price is NOT a column: it's the cheapest active offer.
#[Fillable([
    'slug', 'title', 'description', 'cover_image_url',
    'platform_id', 'region_id', 'type', 'release_date', 'list_price_cents', 'search_aliases',
])]
class Product extends Model
{
    protected function casts(): array
    {
        return [
            'type' => ProductType::class,   // $product->type is an enum, not a raw string
            'release_date' => 'date',       // a Carbon date object (like DateOnly / LocalDate)
            'list_price_cents' => 'integer',
        ];
    }

    // products.platform_id -> platforms.id  (like @ManyToOne in JPA)
    /** @return BelongsTo<Platform, $this> */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    // offers.product_id -> products.id  (like @OneToMany in JPA)
    /** @return HasMany<Offer, $this> */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }
}
