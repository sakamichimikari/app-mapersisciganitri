<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di belakang Cloudflare (docs 08 C6): percayai hanya IP Cloudflare agar IP asli pengunjung
        // terbaca (penting untuk kunci akun per IP & rate limit). TRUSTED_PROXIES=cloudflare di produksi.
        if (env('TRUSTED_PROXIES') === 'cloudflare') {
            $middleware->trustProxies(at: require __DIR__.'/cloudflare-ips.php');
        }

        // Header keamanan + Cache-Control no-store untuk /admin, /ortu, /livewire (06 §5, 08 C7).
        $middleware->web(append: [SecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
