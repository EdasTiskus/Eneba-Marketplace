<?php

namespace App\Services\Home;

use App\Models\Platform;

/**
 * Platform shortcuts block: one tile per platform that has products, most
 * products first. The frontend links each tile to /store?platform=<slug>.
 */
class PlatformShortcutsService
{
    /** @return list<array{slug: string, name: string, count: int}> */
    public function shortcuts(int $limit = 8): array
    {
        return Platform::query()
            ->withCount('products')
            // has() = WHERE EXISTS (...). (HAVING on the count alias works in
            // MySQL but not in Postgres, which rejects aliases in HAVING.)
            ->has('products')
            ->orderByDesc('products_count')
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (Platform $p) => ['slug' => $p->slug, 'name' => $p->name, 'count' => $p->products_count])
            ->all();
    }
}
