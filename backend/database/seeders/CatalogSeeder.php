<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Models\Offer;
use App\Models\Platform;
use App\Models\Product;
use App\Models\ProductKey;
use App\Models\Region;
use App\Models\Seller;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

// Demo catalog: platforms, regions, sellers, ~70 products, their offers and keys.
//
// Deterministic: every product gets its own random generator seeded from its
// slug, so the same list always produces exactly the same offers and key codes,
// and ADDING a product never changes the data of the others.
//
// Safe to run repeatedly: only creates products that don't exist yet, and
// never modifies existing ones (orders keep pointing at the same rows).
// Fresh local reset: php artisan migrate:fresh --seed
class CatalogSeeder extends Seeder
{
    private const PLATFORMS = [
        // slug => display name
        'steam' => 'Steam',
        'xbox' => 'Xbox',
        'playstation' => 'PlayStation',
        'nintendo' => 'Nintendo',
        'ea-app' => 'EA app',
        'ubisoft-connect' => 'Ubisoft Connect',
        'battle-net' => 'Battle.net',
    ];

    private const REGIONS = [
        // code => display name
        'global' => 'Global',
        'europe' => 'Europe',
        'north-america' => 'North America',
        'united-kingdom' => 'United Kingdom',
    ];

    private const SELLERS = [
        // fictional sellers: [slug, name, rating, completed sales]
        ['pixelvault', 'PixelVault', 4.9, 18420],
        ['keyhaven', 'KeyHaven', 4.7, 9310],
        ['gamedrop', 'GameDrop', 4.5, 5120],
        ['nordkeys', 'NordKeys', 4.8, 12760],
        ['lootlane', 'LootLane', 4.2, 2310],
        ['balticgames', 'BalticGames', 4.6, 7045],
    ];

    // ---------------------------------------------------------------------
    // THE PRODUCT LIST. One line per sellable listing (game + platform + region).
    //   platform: a slug from PLATFORMS      region: a code from REGIONS
    //   type: game | dlc | gift_card         list_price_cents: 5999 = €59.99
    //   release_date: optional (YYYY-MM-DD)
    // Titles were chosen to exercise search: apostrophes, colons, numbers,
    // roman numerals, and several versions of the same game.
    // ---------------------------------------------------------------------
    private const PRODUCTS = [
        // Games
        ['title' => 'Elden Ring', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2022-02-25'],
        ['title' => 'Elden Ring', 'platform' => 'steam', 'region' => 'europe', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2022-02-25'],
        ['title' => 'Elden Ring', 'platform' => 'xbox', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2022-02-25'],
        ['title' => 'Elden Ring', 'platform' => 'playstation', 'region' => 'europe', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2022-02-25'],
        ['title' => 'Cyberpunk 2077', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2020-12-10'],
        ['title' => 'Cyberpunk 2077', 'platform' => 'xbox', 'region' => 'europe', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2020-12-10'],
        ['title' => 'The Witcher 3: Wild Hunt', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 3999, 'release_date' => '2015-05-19'],
        ['title' => "Baldur's Gate 3", 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2023-08-03'],
        ['title' => "Baldur's Gate 3", 'platform' => 'playstation', 'region' => 'europe', 'type' => 'game', 'list_price_cents' => 6999, 'release_date' => '2023-09-06'],
        ['title' => 'Red Dead Redemption 2', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2019-11-05'],
        ['title' => 'Red Dead Redemption 2', 'platform' => 'xbox', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2018-10-26'],
        ['title' => 'Grand Theft Auto V', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 2999, 'release_date' => '2015-04-14'],
        ['title' => 'Hogwarts Legacy', 'platform' => 'steam', 'region' => 'europe', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2023-02-10'],
        ['title' => 'Diablo IV', 'platform' => 'battle-net', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 6999, 'release_date' => '2023-06-06'],
        ['title' => "Assassin's Creed Shadows", 'platform' => 'ubisoft-connect', 'region' => 'europe', 'type' => 'game', 'list_price_cents' => 6999, 'release_date' => '2025-03-20'],
        ['title' => 'Forza Horizon 5', 'platform' => 'xbox', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2021-11-09'],
        ['title' => 'Helldivers 2', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 3999, 'release_date' => '2024-02-08'],
        ['title' => 'Stardew Valley', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 1399, 'release_date' => '2016-02-26'],
        ['title' => 'Hollow Knight', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 1499, 'release_date' => '2017-02-24'],
        ['title' => 'Black Myth: Wukong', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2024-08-20'],
        ['title' => 'EA Sports FC 25', 'platform' => 'ea-app', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 6999, 'release_date' => '2024-09-27'],
        ['title' => 'Minecraft', 'platform' => 'xbox', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 2999, 'release_date' => '2011-11-18'],
        ['title' => 'Palworld', 'platform' => 'steam', 'region' => 'europe', 'type' => 'game', 'list_price_cents' => 2899, 'release_date' => '2024-01-19'],
        // Added on day 3 (catalog grown to ~70). New rows go anywhere in the
        // list: the seeder only creates products whose slug doesn't exist yet.
        ['title' => 'Sekiro: Shadows Die Twice', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2019-03-22'],
        ['title' => 'Dark Souls III', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2016-04-12'],
        ['title' => 'Monster Hunter Wilds', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 6999, 'release_date' => '2025-02-28'],
        ['title' => 'Resident Evil 4', 'platform' => 'steam', 'region' => 'north-america', 'type' => 'game', 'list_price_cents' => 3999, 'release_date' => '2023-03-24'],
        ['title' => 'God of War', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 4999, 'release_date' => '2022-01-14'],
        ['title' => 'God of War Ragnarök', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2024-09-19'],
        ['title' => "Ghost of Tsushima Director's Cut", 'platform' => 'steam', 'region' => 'europe', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2024-05-16'],
        ['title' => "Marvel's Spider-Man Remastered", 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2022-08-12'],
        ['title' => 'The Last of Us Part I', 'platform' => 'steam', 'region' => 'europe', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2023-03-28'],
        ['title' => 'Lies of P', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2023-09-19'],
        ['title' => 'Terraria', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 999, 'release_date' => '2011-05-16'],
        ['title' => 'Hades II', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 2999, 'release_date' => '2025-09-25'],
        ['title' => 'Sea of Thieves', 'platform' => 'xbox', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 3999, 'release_date' => '2018-03-20'],
        ['title' => 'It Takes Two', 'platform' => 'ea-app', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 3999, 'release_date' => '2021-03-26'],
        ['title' => 'Far Cry 6', 'platform' => 'ubisoft-connect', 'region' => 'europe', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2021-10-07'],
        ['title' => "Assassin's Creed Valhalla", 'platform' => 'ubisoft-connect', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2020-11-10'],
        ['title' => 'Cities: Skylines II', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 4999, 'release_date' => '2023-10-24'],
        ['title' => 'The Elder Scrolls V: Skyrim Special Edition', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 3999, 'release_date' => '2016-10-28'],
        ['title' => 'Fallout 4', 'platform' => 'steam', 'region' => 'united-kingdom', 'type' => 'game', 'list_price_cents' => 1999, 'release_date' => '2015-11-10'],
        ['title' => 'Persona 5 Royal', 'platform' => 'steam', 'region' => 'global', 'type' => 'game', 'list_price_cents' => 5999, 'release_date' => '2022-10-21'],
        ['title' => 'Starfield', 'platform' => 'xbox', 'region' => 'europe', 'type' => 'game', 'list_price_cents' => 6999, 'release_date' => '2023-09-06'],
        ['title' => 'Hogwarts Legacy', 'platform' => 'playstation', 'region' => 'europe', 'type' => 'game', 'list_price_cents' => 6999, 'release_date' => '2023-02-10'],
        // DLC
        ['title' => 'Elden Ring: Shadow of the Erdtree', 'platform' => 'steam', 'region' => 'global', 'type' => 'dlc', 'list_price_cents' => 3999, 'release_date' => '2024-06-21'],
        ['title' => 'Cyberpunk 2077: Phantom Liberty', 'platform' => 'steam', 'region' => 'global', 'type' => 'dlc', 'list_price_cents' => 2999, 'release_date' => '2023-09-26'],
        ['title' => 'The Witcher 3: Wild Hunt - Blood and Wine', 'platform' => 'steam', 'region' => 'global', 'type' => 'dlc', 'list_price_cents' => 1999, 'release_date' => '2016-05-31'],
        ['title' => 'Monster Hunter World: Iceborne', 'platform' => 'steam', 'region' => 'global', 'type' => 'dlc', 'list_price_cents' => 3999, 'release_date' => '2020-01-09'],
        ['title' => 'Starfield: Shattered Space', 'platform' => 'steam', 'region' => 'global', 'type' => 'dlc', 'list_price_cents' => 2999, 'release_date' => '2024-09-30'],
        ['title' => 'Dark Souls III: The Ringed City', 'platform' => 'steam', 'region' => 'global', 'type' => 'dlc', 'list_price_cents' => 1499, 'release_date' => '2017-03-28'],
        ['title' => 'Diablo IV: Vessel of Hatred', 'platform' => 'battle-net', 'region' => 'global', 'type' => 'dlc', 'list_price_cents' => 3999, 'release_date' => '2024-10-08'],
        ['title' => 'Lies of P: Overture', 'platform' => 'steam', 'region' => 'global', 'type' => 'dlc', 'list_price_cents' => 2999, 'release_date' => '2025-06-05'],
        ['title' => 'Fallout 4: Far Harbor', 'platform' => 'steam', 'region' => 'global', 'type' => 'dlc', 'list_price_cents' => 2499, 'release_date' => '2016-05-19'],

        // Gift cards (list price = face value)
        ['title' => 'Steam Wallet Gift Card 20 EUR', 'platform' => 'steam', 'region' => 'europe', 'type' => 'gift_card', 'list_price_cents' => 2000],
        ['title' => 'Steam Wallet Gift Card 50 EUR', 'platform' => 'steam', 'region' => 'europe', 'type' => 'gift_card', 'list_price_cents' => 5000],
        ['title' => 'PlayStation Store Gift Card 20 EUR', 'platform' => 'playstation', 'region' => 'europe', 'type' => 'gift_card', 'list_price_cents' => 2000],
        ['title' => 'Xbox Game Pass Ultimate 1 Month', 'platform' => 'xbox', 'region' => 'global', 'type' => 'gift_card', 'list_price_cents' => 1799],
        ['title' => 'Nintendo eShop Gift Card 25 EUR', 'platform' => 'nintendo', 'region' => 'europe', 'type' => 'gift_card', 'list_price_cents' => 2500],
        ['title' => 'Steam Wallet Gift Card 10 EUR', 'platform' => 'steam', 'region' => 'europe', 'type' => 'gift_card', 'list_price_cents' => 1000],
        ['title' => 'Steam Wallet Gift Card 100 EUR', 'platform' => 'steam', 'region' => 'europe', 'type' => 'gift_card', 'list_price_cents' => 10000],
        ['title' => 'PlayStation Store Gift Card 50 EUR', 'platform' => 'playstation', 'region' => 'europe', 'type' => 'gift_card', 'list_price_cents' => 5000],
        // Foreign-currency cards: list price = face value converted to EUR (prices are always EUR cents).
        ['title' => 'PlayStation Store Gift Card 10 GBP', 'platform' => 'playstation', 'region' => 'united-kingdom', 'type' => 'gift_card', 'list_price_cents' => 1199],
        ['title' => 'Xbox Gift Card 15 EUR', 'platform' => 'xbox', 'region' => 'europe', 'type' => 'gift_card', 'list_price_cents' => 1500],
        ['title' => 'Xbox Gift Card 25 USD', 'platform' => 'xbox', 'region' => 'north-america', 'type' => 'gift_card', 'list_price_cents' => 2299],
        ['title' => 'Nintendo eShop Gift Card 15 EUR', 'platform' => 'nintendo', 'region' => 'europe', 'type' => 'gift_card', 'list_price_cents' => 1500],
        ['title' => 'Nintendo eShop Gift Card 50 EUR', 'platform' => 'nintendo', 'region' => 'europe', 'type' => 'gift_card', 'list_price_cents' => 5000],
        ['title' => 'Xbox Game Pass Premium 3 Months', 'platform' => 'xbox', 'region' => 'global', 'type' => 'gift_card', 'list_price_cents' => 3999],
        ['title' => 'PlayStation Plus Essential 3 Months', 'platform' => 'playstation', 'region' => 'europe', 'type' => 'gift_card', 'list_price_cents' => 2499],
        ['title' => 'Battle.net Gift Card 20 EUR', 'platform' => 'battle-net', 'region' => 'europe', 'type' => 'gift_card', 'list_price_cents' => 2000],
        ['title' => 'EA Play 1 Month', 'platform' => 'xbox', 'region' => 'global', 'type' => 'gift_card', 'list_price_cents' => 599],
    ];

    // Characters for demo key codes (no 0/O or 1/I to avoid confusion).
    private const KEY_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function run(): void
    {
        // One transaction: either all missing products are created, or none.
        DB::transaction(function () {
            $platformIds = $this->seedLookup(Platform::class, self::PLATFORMS, 'slug');
            $regionIds = $this->seedLookup(Region::class, self::REGIONS, 'code');
            $sellerIds = $this->seedSellers();

            // Only products that don't exist yet (matched by slug) are created.
            // Existing products, their offers and keys are never modified, so
            // orders that point at them stay valid. That's how production gets
            // new catalog rows on the next deploy (SEED_DEMO_DATA=true).
            $existing = Product::query()->pluck('slug')->flip();
            $created = $offers = 0;

            $keyRows = [];
            foreach (self::PRODUCTS as $row) {
                if ($existing->has($this->slugFor($row))) {
                    continue;
                }
                $product = $this->createProduct($row, $platformIds, $regionIds);
                $created++;

                // Per-product generator: same slug -> same "random" offers and keys.
                $rng = new Randomizer(new Mt19937(crc32($product->slug)));

                foreach ($this->pickSellers($rng, $sellerIds) as $sellerId) {
                    $offer = Offer::create([
                        'product_id' => $product->id,
                        'seller_id' => $sellerId,
                        'price_cents' => $this->offerPrice($rng, $product),
                    ]);
                    $offers++;

                    foreach ($this->keyCodes($rng) as $code) {
                        $keyRows[] = $this->keyRow($offer->id, $code);
                    }
                }
            }

            // Keys are inserted in bulk (one query per 500) instead of one by one:
            // Neon is a network hop away, so hundreds of single inserts would be slow.
            foreach (array_chunk($keyRows, 500) as $chunk) {
                DB::table('product_keys')->insert($chunk);
            }

            $this->command?->info(sprintf(
                'Catalog: %d new products (%d offers, %d keys), %d already existed.',
                $created, $offers, count($keyRows), $existing->count(),
            ));
        });
    }

    private function slugFor(array $row): string
    {
        return Str::slug("{$row['title']} {$row['platform']} {$row['region']}");
    }

    /**
     * Finds or creates each platform/region (like the products: never changes
     * existing rows). firstOrCreate = SELECT, and INSERT only if not found.
     *
     * @return array<string, int> slug/code => id
     */
    private function seedLookup(string $modelClass, array $items, string $keyColumn): array
    {
        $ids = [];
        foreach ($items as $key => $name) {
            $ids[$key] = $modelClass::firstOrCreate([$keyColumn => $key], ['name' => $name])->id;
        }

        return $ids;
    }

    /** @return list<int> */
    private function seedSellers(): array
    {
        return array_map(
            fn (array $s) => Seller::firstOrCreate(
                ['slug' => $s[0]],
                ['name' => $s[1], 'rating' => $s[2], 'completed_sales' => $s[3]],
            )->id,
            self::SELLERS,
        );
    }

    private function createProduct(array $row, array $platformIds, array $regionIds): Product
    {
        // Fail loudly with a helpful message on typos in the list above.
        if (! isset($platformIds[$row['platform']])) {
            throw new RuntimeException("Unknown platform '{$row['platform']}' for '{$row['title']}'. Use one of: ".implode(', ', array_keys($platformIds)));
        }
        if (! isset($regionIds[$row['region']])) {
            throw new RuntimeException("Unknown region '{$row['region']}' for '{$row['title']}'. Use one of: ".implode(', ', array_keys($regionIds)));
        }

        $type = ProductType::from($row['type']);   // throws on an invalid type
        $platformName = self::PLATFORMS[$row['platform']];
        $regionName = self::REGIONS[$row['region']];

        return Product::create([
            'slug' => $this->slugFor($row),
            'title' => $row['title'],
            'description' => $row['description'] ?? $this->defaultDescription($row['title'], $type, $platformName, $regionName),
            'cover_image_url' => null,   // set by ImageSeeder (runs after this one)
            'platform_id' => $platformIds[$row['platform']],
            'region_id' => $regionIds[$row['region']],
            'type' => $type,
            'release_date' => $row['release_date'] ?? null,
            'list_price_cents' => $row['list_price_cents'],
        ]);
    }

    private function defaultDescription(string $title, ProductType $type, string $platform, string $region): string
    {
        $what = match ($type) {
            ProductType::Game => 'game key',
            ProductType::Dlc => 'DLC key',
            ProductType::GiftCard => 'gift card code',
        };

        return "{$title}: a digital {$what} for {$platform}. Region: {$region}. "
            .'Delivered instantly after payment and shown in your order history.';
    }

    /** 2-4 distinct sellers per product. */
    private function pickSellers(Randomizer $rng, array $sellerIds): array
    {
        return array_slice($rng->shuffleArray($sellerIds), 0, $rng->getInt(2, 4));
    }

    /** Integer-only price math (cents), ending in 9 like real store prices. */
    private function offerPrice(Randomizer $rng, Product $product): int
    {
        // Gift cards sell close to face value; games/DLC get bigger discounts.
        $percent = $product->type === ProductType::GiftCard ? $rng->getInt(88, 99) : $rng->getInt(40, 95);
        $cents = intdiv($product->list_price_cents * $percent, 100);

        return max(99, intdiv($cents, 10) * 10 + 9);   // e.g. 3412 -> 3419
    }

    /** 1-6 keys per offer, but ~1 in 10 offers is out of stock (0 keys). */
    private function keyCodes(Randomizer $rng): array
    {
        $count = $rng->getInt(1, 10) === 1 ? 0 : $rng->getInt(1, 6);
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $groups = array_map(fn () => $rng->getBytesFromString(self::KEY_ALPHABET, 5), range(1, 3));
            $codes[] = 'DEMO-'.implode('-', $groups);   // obviously fake: DEMO-7KQ2M-...
        }

        return $codes;
    }

    /**
     * A raw row for the bulk insert. Bulk inserts bypass Eloquent, so the model's
     * 'encrypted' cast and the code_hash hook don't run: we do both by hand,
     * with the exact same functions the model uses.
     */
    private function keyRow(int $offerId, string $code): array
    {
        $now = now();

        return [
            'offer_id' => $offerId,
            'code' => Crypt::encryptString($code),
            'code_hash' => ProductKey::hashCode($code),
            'status' => 'available',
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
