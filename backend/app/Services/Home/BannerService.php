<?php

namespace App\Services\Home;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Collection;

/** Banner block: banners whose date window includes now, in order. */
class BannerService
{
    /** @return Collection<int, Banner> */
    public function current(int $limit = 5): Collection
    {
        return Banner::query()->current()->limit($limit)->get();
    }
}
