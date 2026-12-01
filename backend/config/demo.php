<?php

// Demo data settings.
// Why a config file instead of env() in the seeder: the container runs
// `php artisan config:cache`, and after that env() returns null everywhere
// except inside config files. Code must read config('demo.*') instead.
return [
    // A shared demo account for reviewers, so they can try checkout without
    // registering. Created only when DEMO_USER_PASSWORD is set.
    'user_email' => env('DEMO_USER_EMAIL', 'demo@example.com'),
    'user_password' => env('DEMO_USER_PASSWORD'),
];
