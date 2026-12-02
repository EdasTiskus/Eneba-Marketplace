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
        'Xbox Game Pass Premium 3 Months' => 'gamepass',
        'Resident Evil 4' => 're4, re 4, resident evil iv',
        'God of War' => 'gow',
        // "ö" is not [a-z0-9], so the title normalizes to "ragnar k"; the alias
        // makes the way people actually type it an exact match.
        'God of War Ragnarök' => 'god of war ragnarok, gow ragnarok',
        "Marvel's Spider-Man Remastered" => 'spiderman',
        'The Last of Us Part I' => 'tlou, last of us 1, the last of us part 1',
        'The Elder Scrolls V: Skyrim Special Edition' => 'tes 5, elder scrolls 5, skyrim se',
        "Assassin's Creed Valhalla" => 'ac valhalla',
        'Persona 5 Royal' => 'p5r',
        'Hades II' => 'hades 2',
        'Dark Souls III' => 'dark souls 3, ds3',
        'Dark Souls III: The Ringed City' => 'dark souls 3 ringed city, ds3 ringed city',
        'Diablo IV: Vessel of Hatred' => 'diablo 4 vessel of hatred',
        'Cities: Skylines II' => 'cities skylines 2',
        'Monster Hunter World: Iceborne' => 'mhw iceborne',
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
