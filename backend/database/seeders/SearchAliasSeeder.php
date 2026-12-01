<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

// Search aliases: names people type that letters alone can't match
// ("gta 5" will never be similar to "Grand Theft Auto V").
//
// Separate from CatalogSeeder because it must also reach databases that are
// already seeded (CatalogSeeder skips those). Idempotent: it just sets the
// aliases for every product with that title, so running it again changes nothing.
class SearchAliasSeeder extends Seeder
{
    private const ALIASES = [
        // title => aliases (normalized into products.search_text by Postgres)
        'Grand Theft Auto V' => 'gta 5, gta v, gta5, gtav',
        'Red Dead Redemption 2' => 'rdr2, rdr 2',
        "Baldur's Gate 3" => 'bg3, bg 3',
        'EA Sports FC 25' => 'fifa 25, fc25',
        'Diablo IV' => 'diablo 4',
        'Cyberpunk 2077' => 'cp2077',
        'The Witcher 3: Wild Hunt' => 'tw3',
        'Xbox Game Pass Ultimate 1 Month' => 'gamepass, xgpu',
    ];

    public function run(): void
    {
        $updated = 0;
        foreach (self::ALIASES as $title => $aliases) {
            $updated += Product::query()->where('title', $title)->update(['search_aliases' => $aliases]);
        }

        $this->command?->info("Search aliases set on {$updated} products.");
    }
}
