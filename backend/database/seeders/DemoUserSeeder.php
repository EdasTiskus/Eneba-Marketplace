<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// Shared demo account for reviewers (credentials documented in the README).
// Only created when DEMO_USER_PASSWORD is set, so no environment gets a
// known-password account by accident. Idempotent: re-running updates the
// password to the configured one.
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('demo.user_password');
        if (! $password) {
            $this->command?->info('DEMO_USER_PASSWORD not set, skipping demo account.');

            return;
        }

        User::updateOrCreate(
            ['email' => config('demo.user_email')],
            ['name' => 'Demo Buyer', 'password' => $password],   // 'hashed' cast bcrypts it
        );

        $this->command?->info('Demo account ready: '.config('demo.user_email'));
    }
}
