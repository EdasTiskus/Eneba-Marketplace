<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Note: no UserFactory here. Factories use Faker, a dev-only dependency
     * that isn't installed in the production Docker image (--no-dev).
     */
    public function run(): void
    {
        $this->call(CatalogSeeder::class);      // adds missing products only, never changes existing ones
        $this->call(SearchAliasSeeder::class);  // idempotent, also updates existing catalogs
        $this->call(DemoUserSeeder::class);     // only if DEMO_USER_PASSWORD is set
        $this->call(HomeSeeder::class);         // skips if a homepage layout exists
        $this->call(ImageSeeder::class);        // idempotent; after Catalog + Home (matches their titles)
    }
}
