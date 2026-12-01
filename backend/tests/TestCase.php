<?php

namespace Tests;

use Dotenv\Dotenv;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Safety guard. Tests use RefreshDatabase, which DROPS ALL TABLES.
     * If .env.testing were missing, Laravel would silently fall back to .env
     * and wipe the dev database (or worse). So refuse to run unless
     * .env.testing is loaded and points at a different database host than .env.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        if ($app->environmentFile() !== '.env.testing' || ! $app->environment('testing')) {
            throw new RuntimeException('Refusing to run tests: backend/.env.testing is missing or not loaded.');
        }

        $testUrl = (string) config('database.connections.pgsql.url');
        $testHost = parse_url($testUrl, PHP_URL_HOST);
        if (! $testHost) {
            throw new RuntimeException('Refusing to run tests: DB_URL in backend/.env.testing is empty.');
        }

        $envFile = $app->basePath('.env');
        if (is_file($envFile)) {
            $devUrl = Dotenv::parse((string) file_get_contents($envFile))['DB_URL'] ?? '';
            if (parse_url($devUrl, PHP_URL_HOST) === $testHost) {
                throw new RuntimeException('Refusing to run tests: .env.testing uses the same database host as .env.');
            }
        }

        return $app;
    }
}
