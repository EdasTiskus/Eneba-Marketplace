<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Outside production, make Eloquent throw instead of silently:
        //  - lazy loading relations (N+1 queries) -> forces eager loading with ->with()
        //  - mass-assigning attributes not listed in #[Fillable]
        //  - reading attributes that weren't selected from the database
        // In production a slow query is better than a crashed page, so it's off there.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
