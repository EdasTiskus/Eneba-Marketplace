<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\HomeSection;
use Illuminate\Database\Seeder;

// Demo homepage: layout + banners. Skips if a layout already exists, so
// changes made in the database later aren't overwritten on the next deploy.
class HomeSeeder extends Seeder
{
    public function run(): void
    {
        if (HomeSection::query()->exists()) {
            $this->command?->info('Homepage already set up, skipping.');

            return;
        }

        $sections = [
            ['type' => 'banner', 'title' => 'Featured', 'position' => 10, 'config' => null],
            ['type' => 'deals', 'title' => 'Hot deals', 'position' => 20, 'config' => ['limit' => 8, 'min_discount_percent' => 40]],
            ['type' => 'best_sellers', 'title' => 'Best sellers', 'position' => 30, 'config' => ['limit' => 8]],
        ];
        foreach ($sections as $section) {
            HomeSection::create($section);
        }

        $banners = [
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
        foreach ($banners as $i => $banner) {
            Banner::create([...$banner, 'position' => ($i + 1) * 10]);
        }

        $this->command?->info('Homepage layout and banners created.');
    }
}
