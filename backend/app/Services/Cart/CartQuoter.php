<?php

namespace App\Services\Cart;

use App\Models\Offer;

/**
 * Prices a browser-side cart with CURRENT server data.
 *
 * The cart lives in the browser as [{offer_id, quantity}] (no prices). This
 * service looks up today's price and stock for each line, so the cart page
 * always shows real numbers and can warn about problems. Checkout will price
 * the order the same way: the client never supplies a price.
 */
class CartQuoter
{
    /**
     * @param  list<array{offer_id: int, quantity: int}>  $items
     * @return array{items: list<array<string, mixed>>, total_cents: int, has_problems: bool}
     */
    public function quote(array $items): array
    {
        // One query for all offers (+ eager loads), however many lines the cart has.
        $offers = Offer::query()
            ->with(['seller', 'product.platform', 'product.region'])
            ->withCount(['keys as stock' => fn ($k) => $k->sellable()])
            ->whereIn('id', array_column($items, 'offer_id'))
            ->get()
            ->keyBy('id');

        $lines = [];
        $total = 0;
        foreach ($items as $item) {
            $offer = $offers->get($item['offer_id']);
            $requested = $item['quantity'];

            if (! $offer || ! $offer->is_active || $offer->stock === 0) {
                $lines[] = [
                    'offer_id' => $item['offer_id'],
                    'quantity' => $requested,
                    'problem' => 'unavailable',
                    'stock' => 0,
                    'price_cents' => $offer?->price_cents,
                    'line_total_cents' => 0,
                    'product' => $offer ? $this->product($offer) : null,
                    'seller' => $offer ? ['name' => $offer->seller->name] : null,
                ];

                continue;
            }

            // Not enough keys: price what can actually be bought, flag the rest.
            $buyable = min($requested, $offer->stock);
            $lineTotal = $offer->price_cents * $buyable;   // integer cents
            $total += $lineTotal;

            $lines[] = [
                'offer_id' => $offer->id,
                'quantity' => $requested,
                'problem' => $buyable < $requested ? 'insufficient_stock' : null,
                'stock' => $offer->stock,
                'price_cents' => $offer->price_cents,
                'line_total_cents' => $lineTotal,
                'product' => $this->product($offer),
                'seller' => ['name' => $offer->seller->name],
            ];
        }

        return [
            'items' => $lines,
            'total_cents' => $total,
            'has_problems' => collect($lines)->contains(fn ($line) => $line['problem'] !== null),
        ];
    }

    private function product(Offer $offer): array
    {
        $product = $offer->product;

        return [
            'slug' => $product->slug,
            'title' => $product->title,
            'platform' => $product->platform->name,
            'region' => $product->region->name,
            'region_code' => $product->region->code,   // for the cart's "can I activate this?" check
            'cover_image_url' => $product->cover_image_url,
        ];
    }
}
