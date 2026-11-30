<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render's load balancer terminates HTTPS and forwards to us over HTTP.
        // Render doesn't publish fixed proxy IPs, so we can't list them ('*'),
        // and the container is only reachable through that proxy.
        // We trust only the two headers we need:
        //   PROTO -> Laravel knows the original request was https
        //   FOR   -> the client's IP, used by rate limiting
        // X-Forwarded-Host/Port/Prefix are NOT trusted, so a client can't
        // make Laravel build URLs pointing at another domain.
        // Caveat: X-Forwarded-For can contain values the client sent, so the
        // IP is only "best effort" and must never be the sole security check.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
