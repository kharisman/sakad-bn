<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Configure rate limiters
            RateLimiter::for('krs', function (Request $request) {
                return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
            });
            
            RateLimiter::for('penilaian', function (Request $request) {
                return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
            });
            
            RateLimiter::for('sensitive', function (Request $request) {
                return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
            });
            
            RateLimiter::for('ai-chat', function (Request $request) {
                return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
            });
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global middleware - applies to all requests
        $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);

        // Wajib ganti password awal sebelum memakai aplikasi
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsurePasswordChanged::class);

        $middleware->redirectGuestsTo(function (Request $request) {
            return $request->is('pmb') || $request->is('pmb/*')
                ? route('pmb.login')
                : route('login');
        });
        
        // Middleware aliases
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'log.requests' => \App\Http\Middleware\RequestLoggingMiddleware::class,
            'fakultas.scope' => \App\Http\Middleware\FakultasScopeMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Upload melebihi post_max_size server: kembali ke form dengan pesan, bukan halaman 413.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }
            $maxMb = (int) floor(\App\Http\Controllers\ElearningController::maxUploadKb() / 1024);

            return redirect()->back()->withErrors(['berkas' => "Ukuran file melebihi batas server ({$maxMb} MB)."]);
        });
    })->create();
