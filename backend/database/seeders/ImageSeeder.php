<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Real cover and banner images, matched by title.
 *
 * Idempotent, like SearchAliasSeeder: it UPDATEs existing rows, so it also
 * fixes catalogs that were seeded before images existed (e.g. production,
 * where CatalogSeeder skips because products are already there).
 *
 * Sources (all images belong to their owners; used only for this demo):
 *  - Games: Steam's vertical library art (600x900), by Steam app id.
 *  - DLC, gift cards, Minecraft: product images from eneba.com. Steam has no
 *    library art for these DLCs (404), and gift cards/Minecraft aren't on Steam.
 *    Exception: the Erdtree DLC uses Steam's landscape capsule (see run()).
 *    eneba's URLs are signed by their image proxy, so they must stay exactly
 *    as copied (changing e.g. the size breaks the signature).
 *  - Banners: Steam's wide "library hero" art (1920x620) where it exists.
 *
 * Both CDNs were checked to serve these with our site as the Referer (no
 * hotlink blocking). If one ever fails, the frontend shows the placeholder.
 */
class ImageSeeder extends Seeder
{
    private const STEAM = 'https://shared.akamai.steamstatic.com/store_item_assets/steam/apps/';

    private const ENEBA = 'https://imgproxy.eneba.games/';

    /** Product title => Steam app id (cover = library_600x900.jpg). */
    private const STEAM_COVERS = [
        'Elden Ring' => 1245620,
        'Cyberpunk 2077' => 1091500,
        'The Witcher 3: Wild Hunt' => 292030,
        "Baldur's Gate 3" => 1086940,
        'Red Dead Redemption 2' => 1174180,
        'Grand Theft Auto V' => 271590,
        'Hogwarts Legacy' => 990080,
        'Diablo IV' => 2344520,
        "Assassin's Creed Shadows" => 3159330,
        'Forza Horizon 5' => 1551360,
        'Helldivers 2' => 553850,
        'Stardew Valley' => 413150,
        'Hollow Knight' => 367520,
        'Black Myth: Wukong' => 2358720,
        'EA Sports FC 25' => 2669320,
        'Palworld' => 1623730,
    ];

    /** Product title => eneba image path (after the host). */
    private const ENEBA_COVERS = [
        'Minecraft' => 'kyO3I6VR4R1W0-GCtSyiRNXy3HiJqhz7b0AUrIqTKEg/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy93/NV9aR2wxaHJ2Unpu/THpTVlhUZW4yUjlZ/eE5SRkd3M0JZUk5Q/UlRQejJFLnBuZw',
        'Cyberpunk 2077: Phantom Liberty' => 'aKiSaBVzZbU3VhX8OdGqbmEq79p_SefPxKTndU2IeMU/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9J/VVBHSnNmd0ZlNTdj/b08tTWNOYm5UdUFE/QVZtc1lxWUtkQVpC/bW45cVVvLmpwZw',
        'The Witcher 3: Wild Hunt - Blood and Wine' => 'rBQTzcjaWybkdMtMvn7e5tRVJOn8zLBoza1m9uOdO6Y/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9X/RmF0b0Jfa3FCc2pO/UjBNQ2lnYUd0c0E4/b05qTl8yaHJGUDNG/WFVpODNZLmpwZw',
        'Steam Wallet Gift Card 20 EUR' => 'mZV-D4a1FvLHhP6Saf_9zu5JN_m6_ACuwsl7kL0R7ug/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9S/dF9xbllzdzNmSnFN/TFlCSFh5RExRTVJF/QjRha2x3dDkxVm8w/ckE0WUpZLmpwZWc',
        'Steam Wallet Gift Card 50 EUR' => 'fHTdkGQjdb1RKMOOjMleaBgICXHbAQTMCdRD0KJJ1ZY/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9l/Sk5wRlhoX3pkTThu/TXRkdzhxSnZWQVN6/VGZFeU1CUFZZX09S/UDlmRjA0LmpwZWc',
        'PlayStation Store Gift Card 20 EUR' => 'tKg-RV1hB9aZ6Mp8w3y-7oaDVmPewry1NWE50bstGes/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9p/blFKd05rMEctdGpj/UUxWUktWejAyRFZk/X25nNy1xMUpzbzh1/eGN2R2E4LmpwZWc',
        'Xbox Game Pass Ultimate 1 Month' => 'thMt-99ZY0VTDIVOJUGko0QA7BoiTzPKSdWd3U1AoGs/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9B/TWNUT19BUnZ3UW5G/c0I4U19XLTZHbkd6/d0ZpeGtNNXJCcEky/XzVqU2M4LmpwZw',
        'Nintendo eShop Gift Card 25 EUR' => '1atODYfkNs6JgKx6FQDN0NPf9PRZz1omI2Mu9ek_imI/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9B/QVJObWh5U3AyazRQ/MlQ4dS02amMzdllG/Mzd4NFl3ZHpDQVJC/cTFLMWxZLmpwZWc',
    ];

    public function run(): void
    {
        $covers = [];
        foreach (self::STEAM_COVERS as $title => $appId) {
            $covers[$title] = self::STEAM."{$appId}/library_600x900.jpg";
        }
        foreach (self::ENEBA_COVERS as $title => $path) {
            $covers[$title] = self::ENEBA.$path;
        }
        // Every portrait image of this DLC has a platform bar printed on it
        // (eneba's PC box art: a "STEAM" bar that our 3:4 crop cut in half;
        // the others say PS5/Xbox). Steam's own landscape capsule is clean;
        // the frontend shows landscape art whole instead of cropping it.
        $covers['Elden Ring: Shadow of the Erdtree'] = self::STEAM.'2778580/capsule_616x353.jpg';

        $products = 0;
        foreach ($covers as $title => $url) {
            // One title can be several products (e.g. Elden Ring on 4 platforms).
            $products += Product::query()->where('title', $title)->update(['cover_image_url' => $url]);
        }

        // Banner titles come from HomeSeeder. Steam has no wide art for the
        // Erdtree DLC, so that banner uses the base game's hero image; gift
        // cards have no wide art at all, so that banner shows the card itself
        // (the frontend puts square images on the right instead of cropping).
        $bannerImages = [
            'Elden Ring: Shadow of the Erdtree' => self::STEAM.'1245620/library_hero.jpg',
            'Gift cards, delivered instantly' => self::ENEBA.self::ENEBA_COVERS['Steam Wallet Gift Card 50 EUR'],
            'Up to 60% off games' => self::STEAM.'1091500/library_hero.jpg',
        ];

        $banners = 0;
        foreach ($bannerImages as $title => $url) {
            $banners += Banner::query()->where('title', $title)->update(['image_url' => $url]);
        }

        $this->command?->info("Images set on {$products} products and {$banners} banners.");
    }
}
