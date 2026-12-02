<?php

namespace App\Console\Commands;

use App\Models\Offer;
use App\Models\ProductKey;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Keeps the demo shop buyable: reviewers' test purchases must not sell it out.
 *
 *   php artisan demo:restock
 *
 * Every ACTIVE offer that has ever had keys, and has fewer than --min sellable
 * keys now, gets new keys up to --target. Offers that never had a key are the
 * catalog's deliberately out-of-stock offers: they stay out of stock.
 * Sold keys and existing orders are never touched: only new rows are added.
 *
 * Runs at every container start on Render (docker/entrypoint.sh). The free
 * instance sleeps after 15 idle minutes, so a reviewer arriving after a quiet
 * spell gets a freshly stocked shop, without a cron job.
 */
#[Signature('demo:restock {--min=2 : Restock offers with fewer sellable keys than this} {--target=5 : Sellable keys per offer after restocking}')]
#[Description('Top up demo key stock so test purchases cannot sell out the shop')]
class RestockDemoKeys extends Command
{
    // Same alphabet as CatalogSeeder (no 0/O or 1/I).
    private const KEY_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function handle(): int
    {
        $min = max(1, (int) $this->option('min'));
        $target = max($min, (int) $this->option('target'));

        // One query: each active offer with its sellable and total key counts.
        $offers = Offer::query()
            ->where('is_active', true)
            ->withCount(['keys as sellable_count' => fn ($q) => $q->sellable(), 'keys as total_count'])
            ->get()
            ->filter(fn (Offer $o) => $o->total_count > 0 && $o->sellable_count < $min);

        $added = 0;
        foreach ($offers as $offer) {
            for ($i = $offer->sellable_count; $i < $target; $i++) {
                // Through the model, so the code is encrypted and its HMAC
                // fingerprint (code_hash) is set exactly like for every key.
                ProductKey::create(['offer_id' => $offer->id, 'code' => $this->newCode()]);
                $added++;
            }
        }

        $this->info("Restocked {$offers->count()} offers with {$added} new keys.");

        return self::SUCCESS;
    }

    /** DEMO-XXXXX-XXXXX-XXXXX from a cryptographically secure random source. */
    private function newCode(): string
    {
        $randomizer = new \Random\Randomizer;   // default engine: secure random
        $groups = array_map(fn () => $randomizer->getBytesFromString(self::KEY_ALPHABET, 5), range(1, 3));

        return 'DEMO-'.implode('-', $groups);
    }
}
