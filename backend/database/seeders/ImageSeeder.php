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
        'Sekiro: Shadows Die Twice' => 814380,
        'Dark Souls III' => 374320,
        'Monster Hunter Wilds' => 2246340,
        'Resident Evil 4' => 2050650,
        'God of War' => 1593500,
        'God of War Ragnarök' => 2322010,
        "Ghost of Tsushima Director's Cut" => 2215430,
        "Marvel's Spider-Man Remastered" => 1817070,
        'The Last of Us Part I' => 1888930,
        'Lies of P' => 1627720,
        'Terraria' => 105600,
        'Hades II' => 1145350,
        'Sea of Thieves' => 1172620,
        'It Takes Two' => 1426210,
        'Far Cry 6' => 2369390,
        "Assassin's Creed Valhalla" => 2208920,
        'Cities: Skylines II' => 949230,
        'The Elder Scrolls V: Skyrim Special Edition' => 489830,
        'Fallout 4' => 377160,
        'Persona 5 Royal' => 1687950,
        'Starfield' => 1716740,
        'Lies of P: Overture' => 2848330,   // the one DLC with portrait library art
    ];

    /**
     * Product title => eneba image path (after the host). All portrait: every
     * product has a portrait cover (checked: no landscape images in the catalog).
     */
    private const ENEBA_COVERS = [
        // DLC without portrait art on Steam (library_600x900 is 404): eneba's
        // PC/Steam box art. The frontend anchors eneba images at the top, so
        // the Erdtree box art's "STEAM" bar stays whole (centre crop halved it).
        'Elden Ring: Shadow of the Erdtree' => 'vl9_3h1UBuuzYIYE0-AJEgTAX6DgmOWlzthTC8XojGI/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9B/SkNIVUtKLVVaOG9p/Q05tU1g4ZFc3T2dB/UUY0Y3hMcVNzRlJ4/Qm5tdmpzLmpwZw',
        'Monster Hunter World: Iceborne' => '-iraPn3wCBAcErEI7uHRvy3m29Ot6153n_CAjCTksTk/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy82/Tm55b2lraXhxNEx5/aEhCbi1JWlhqcVFx/VnV3X0lnY0prUGk2/bkoydDlJLmpwZWc',
        'Starfield: Shattered Space' => 'jdDdcWmSECzqdmNVmBJcb_fhC7X96NIMpFLZ135lrOw/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9p/dkRnVFU2cUtBRk1f/cFRxYy1rYXVrOG9h/NExreEZOdTNKTkhw/QlUxblh3LmpwZw',
        'Dark Souls III: The Ringed City' => 'qOL6Qh1vzKcswACNh_Gq3TouC-fyW4VWvHnDAihu7x4/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9Y/Rk9PeDJYZGhDT0RQ/QURITGxpYXllcktV/QnNFc3VnaW9jTGZz/XzVVaUdnLmpwZWc',
        // eneba only lists Xbox versions of this DLC; the standard edition art
        // has no platform branding on it, so it fits our Battle.net product.
        'Diablo IV: Vessel of Hatred' => 'dzFL0QBCOSs2H72Bm6zZz1wwQG8Uw2lcjMTr730YNPs/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9M/eXVTM014M1BTbGF2/bVBrbllQZUNrWHZv/VjRSamVoNFhTWnVX/eDZxT3U0LmpwZw',
        'Fallout 4: Far Harbor' => 'i2ueJPpUvRQDCb0K2OIuIIR3fQCTMSVwXeAsoPBie3M/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9X/NVR6Y3NDLmpwZw',
        'Minecraft' => 'kyO3I6VR4R1W0-GCtSyiRNXy3HiJqhz7b0AUrIqTKEg/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy93/NV9aR2wxaHJ2Unpu/THpTVlhUZW4yUjlZ/eE5SRkd3M0JZUk5Q/UlRQejJFLnBuZw',
        'Cyberpunk 2077: Phantom Liberty' => 'aKiSaBVzZbU3VhX8OdGqbmEq79p_SefPxKTndU2IeMU/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9J/VVBHSnNmd0ZlNTdj/b08tTWNOYm5UdUFE/QVZtc1lxWUtkQVpC/bW45cVVvLmpwZw',
        'The Witcher 3: Wild Hunt - Blood and Wine' => 'rBQTzcjaWybkdMtMvn7e5tRVJOn8zLBoza1m9uOdO6Y/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9X/RmF0b0Jfa3FCc2pO/UjBNQ2lnYUd0c0E4/b05qTl8yaHJGUDNG/WFVpODNZLmpwZw',
        'Steam Wallet Gift Card 20 EUR' => 'mZV-D4a1FvLHhP6Saf_9zu5JN_m6_ACuwsl7kL0R7ug/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9S/dF9xbllzdzNmSnFN/TFlCSFh5RExRTVJF/QjRha2x3dDkxVm8w/ckE0WUpZLmpwZWc',
        'Steam Wallet Gift Card 50 EUR' => 'fHTdkGQjdb1RKMOOjMleaBgICXHbAQTMCdRD0KJJ1ZY/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9l/Sk5wRlhoX3pkTThu/TXRkdzhxSnZWQVN6/VGZFeU1CUFZZX09S/UDlmRjA0LmpwZWc',
        'PlayStation Store Gift Card 20 EUR' => 'tKg-RV1hB9aZ6Mp8w3y-7oaDVmPewry1NWE50bstGes/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9p/blFKd05rMEctdGpj/UUxWUktWejAyRFZk/X25nNy1xMUpzbzh1/eGN2R2E4LmpwZWc',
        'Xbox Game Pass Ultimate 1 Month' => 'thMt-99ZY0VTDIVOJUGko0QA7BoiTzPKSdWd3U1AoGs/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9B/TWNUT19BUnZ3UW5G/c0I4U19XLTZHbkd6/d0ZpeGtNNXJCcEky/XzVqU2M4LmpwZw',
        'Nintendo eShop Gift Card 25 EUR' => '1atODYfkNs6JgKx6FQDN0NPf9PRZz1omI2Mu9ek_imI/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9B/QVJObWh5U3AyazRQ/MlQ4dS02amMzdllG/Mzd4NFl3ZHpDQVJC/cTFLMWxZLmpwZWc',
        'Steam Wallet Gift Card 10 EUR' => 'ZPpRvRbcYnuRgn9LSBQV0OwiBD_zvGF4hs6VrJkTK-A/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9X/MEZ6VGM2eFRsc0kt/dnpEbEhXRXplY2I2/dXlFWl9WOVpsWkMt/UlpmUXI4LmpwZWc',
        'Steam Wallet Gift Card 100 EUR' => '6EfXV9p6vIjWUc993dKOAnNXbxAJOZ332ReONOFscBA/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy90/OVBXN1dSaFJjcnJi/ZmtMTURKVy00TDl2/UFZCamFyZmZTTE9R/dUtmMmc4LmpwZWc',
        'PlayStation Store Gift Card 50 EUR' => 'gHwXg6vWoj_Ja0lAZ7RtUcTZ0dnulblUbCRXm4mZFv8/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9R/dFRKQUs4NlZUQTJC/SkVscVNLMmpfQ05J/Ni1WSjZONVpwdDVJ/TUFkMTJ3LmpwZWc',
        'PlayStation Store Gift Card 10 GBP' => 'OEfQACxXhlMwLYs3hG1tPr6pt-X4kSgy9X5ZwB2w1ZU/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy94/UGIwR3pMWktxOUJN/VUVDeDV3d2E3RnJX/X3hBczB1LWpEazlv/c3RrVW9zLmpwZWc',
        'Xbox Gift Card 15 EUR' => 'Kuou3IsxuE1oxl3eXw7mCVcUQJiNQw9TPxZzo3MuSVU/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9Q/em5wd3JONXRWcHNa/TkFwSGc0T3hyVURr/RnFXNUdSZ25zNzVN/cnlJbkFrLmpwZWc',
        'Xbox Gift Card 25 USD' => '6swhTMaw4XRzeEb7CG3h7fE0TTpdRIGv5XaAJs-zfZg/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9D/YVYtTS1xTEtnRHcw/MG1Gc0hqckgycW54/RDhVeXVZcVJmamlf/d1lzRzZBLmpwZWc',
        'Nintendo eShop Gift Card 15 EUR' => '82v5DY4-awgATBAjt3Gj6yYGFgoOm9oUYqjGrAHR7Kg/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy84/RFlQOHEwZGUzVUdo/cnlxVUx2alpEdUVt/Z1BIMTJDdnNZb2Nq/ZG5Za1RzLmpwZWc',
        'Nintendo eShop Gift Card 50 EUR' => 'ehvpbqlqmkqx5-LUYiL34EVGxmR1uxnZkjDoqZGtOlA/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9U/U2ZCRjJ4LW5ockRM/WXVrMWR5VUV2X2Rm/YjR5R05PblFSWW1f/dHpUeEhZLmpwZWc',
        'Xbox Game Pass Premium 3 Months' => '5RfGYSTgCQT4ubcLvzGkQK_l6VFsc622WQr-9oyFnJk/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy96/VWprZUx0b09wYmFB/XzFnek5sM1JleEg5/ZWxCc3dicVpwazd3/WXdBWjN3LnBuZw',
        'PlayStation Plus Essential 3 Months' => 'gs51e7Ds0Rw81K3531bOXp3QwYpmxCMNnFwzk0g0oD0/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9R/anBWQ0IycDRxVVZp/cVdTY3AyQXVacDNB/TWZWanZIRzZCUkd3/NUZnUEFNLnBuZw',
        'Battle.net Gift Card 20 EUR' => 'rLYwnPibiPjZZcrT-oo7WyZWSMISuibeydPZ2r3qPJY/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9E/bHREdGg2YnZoUmFx/c3ZKM1BsVEFlREpm/VXRCMGhEV2dMUkdq/aTJnSjhvLmpwZWc',
        'EA Play 1 Month' => 'so2gF0HzkypxwUM39TpxTKt-Kgf4JtW05An7cydsLEE/rs:fit:600/ar:1/czM6Ly9wcm9kdWN0/cy5lbmViYS5nYW1l/cy9wcm9kdWN0cy9y/NTBnWUFHQ3FaZTdn/cUxaSzZBQUVPdzRy/THRBVG1XbEZ1QWhk/MjVUTVg4LmpwZWc',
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
