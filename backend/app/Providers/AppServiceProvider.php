<?php

namespace App\Providers;

use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\StripePaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Dependency injection: whoever asks for a PaymentGateway gets the one
        // chosen here (like registering an interface in ASP.NET Core's DI).
        $this->app->bind(PaymentGateway::class, function (): PaymentGateway {
            $secret = (string) config('services.stripe.secret');
            // Stripe only with a TEST key (sk_test_ / rk_test_). A live key or
            // no key falls back to the fake gateway: this demo must never be
            // able to charge real money, whatever the environment says.
            $isTestKey = str_starts_with($secret, 'sk_test_') || str_starts_with($secret, 'rk_test_');

            if (config('services.payments.gateway') === 'stripe' && $isTestKey) {
                return new StripePaymentGateway($secret);
            }

            return new FakePaymentGateway;
        });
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

        // Login brute-force protection: 5 attempts per minute per email+IP.
        // Keyed on the email too, because the client IP comes from
        // X-Forwarded-For, which a client can partly control (see bootstrap/app.php).
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(
            mb_strtolower((string) $request->input('email')).'|'.$request->ip()
        ));

        // Registration: 10 accounts per hour per IP, against automated sign-ups.
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
    }
}
