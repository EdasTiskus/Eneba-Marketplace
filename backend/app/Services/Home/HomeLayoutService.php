<?php

namespace App\Services\Home;

use App\Models\HomeSection;

/**
 * The homepage LAYOUT: which blocks to show, in which order, and where each
 * block gets its content. The frontend renders exactly this list; it has no
 * hardcoded idea of what the homepage contains.
 */
class HomeLayoutService
{
    /** block type => the endpoint that serves its content */
    private const SOURCES = [
        'banner' => '/api/home/banners',
        'platforms' => '/api/home/platforms',
        'best_sellers' => '/api/home/best-sellers',
        'deals' => '/api/home/deals',
    ];

    /** @return list<array{id: int, type: string, title: string, source: string}> */
    public function sections(): array
    {
        return HomeSection::query()->visible()->get()
            ->filter(fn (HomeSection $s) => isset(self::SOURCES[$s->type]))
            ->map(fn (HomeSection $s) => [
                'id' => $s->id,
                'type' => $s->type,
                'title' => $s->title,
                // Per-block settings travel as query parameters of its own endpoint.
                'source' => self::SOURCES[$s->type].$this->query($s->config ?? []),
            ])
            ->values()
            ->all();
    }

    private function query(array $config): string
    {
        $allowed = array_intersect_key($config, array_flip(['limit', 'min_discount_percent']));

        return $allowed ? '?'.http_build_query($allowed) : '';
    }
}
