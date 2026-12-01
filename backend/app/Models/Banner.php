<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'subtitle', 'image_url', 'link_url', 'cta_label', 'position', 'active_from', 'active_to'])]
class Banner extends Model
{
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'active_from' => 'datetime',
            'active_to' => 'datetime',
        ];
    }

    /** Banners whose time window includes now (missing bounds = open-ended). */
    #[Scope]
    protected function current(Builder $query): void
    {
        $now = now();
        $query->where(fn ($q) => $q->whereNull('active_from')->orWhere('active_from', '<=', $now))
            ->where(fn ($q) => $q->whereNull('active_to')->orWhere('active_to', '>', $now))
            ->orderBy('position')
            ->orderBy('id');
    }
}
