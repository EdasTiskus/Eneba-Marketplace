<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// One block on the homepage. Reordering, renaming or switching a block off is
// a database change, not a frontend deploy.
#[Fillable(['type', 'title', 'position', 'is_active', 'config'])]
class HomeSection extends Model
{
    public const TYPES = ['banner', 'platforms', 'best_sellers', 'deals'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_active' => 'boolean',
            'config' => 'array',   // JSON column <-> PHP array
        ];
    }

    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('position')->orderBy('id');
    }
}
