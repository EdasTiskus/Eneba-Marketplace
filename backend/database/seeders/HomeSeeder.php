<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\HomeSection;
use Illuminate\Database\Seeder;

// Demo homepage: layout + banners. Idempotent and non-destructive:
// - adds only block TYPES that don't exist yet (so a newly introduced block,
//   like "platforms", also reaches an already-seeded production database),
// - never changes or re-orders existing sections (edits made in the DB stay),
// - creates banners only if there are none.
class HomeSeeder extends Seeder
{
    private const SECTIONS = [
        ['type' => 'banner', 'title' => 'Featured', 'position' => 10, 'config' => null],
        ['type' => 'platforms', 'title' => 'Shop by platform', 'position' => 15, 'config' => null],
        ['type' => 'deals', 'title' => 'Hot deals', 'position' => 20, 'config' => ['limit' => 8, 'min_discount_percent' => 40]],
        ['type' => 'best_sellers', 'title' => 'Best sellers', 'position' => 30, 'config' => ['limit' => 8]],
    ];

    private const BANNERS = [
        [
            'title' => 'Elden Ring: Shadow of the Erdtree',
            'subtitle' => 'The expansion is here. Compare offers from trusted sellers.',
            'link_url' => '/store?q=elden+ring',
            'cta_label' => 'Find your key',
        ],
        [
            'title' => 'Gift cards, delivered instantly',
            'subtitle' => 'Steam, PlayStation, Xbox and Nintendo: top up in seconds.',
            'link_url' => '/store?type=gift_card',
            'cta_label' => 'Browse gift cards',
        ],
        [
            'title' => 'Up to 60% off games',
            'subtitle' => 'Sellers compete on price, you pick the best offer.',
            'link_url' => '/store?sort=discount&in_stock=1',
            'cta_label' => 'See all deals',
        ],
    ];

    public function run(): void
    {
        $existingTypes = HomeSection::query()->pluck('type')->all();
        $added = 0;
        foreach (self::SECTIONS as $section) {
            if (! in_array($section['type'], $existingTypes, true)) {
                HomeSection::create($section);
                $added++;
            }
        }

        if (! Banner::query()->exists()) {
            foreach (self::BANNERS as $i => $banner) {
                Banner::create([...$banner, 'position' => ($i + 1) * 10]);
            }
        }

        $this->command?->info("Homepage: {$added} new section(s) added.");
    }
}
