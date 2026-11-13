<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StatelessPublicPages;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di belakang Cloudflare (docs 08 C6): percayai hanya IP Cloudflare agar IP asli pengunjung
        // terbaca (penting untuk kunci akun per IP & rate limit). Dipasang TANPA syarat: callback ini
        // jalan sebelum .env dimuat, jadi env() di sini selalu null (SEC-03). Aman di lokal/CI karena
        // hanya request dari rentang Cloudflare yang dipercaya. Hanya header FOR dan PROTO yang dipakai
        // (bukan HOST/PREFIX/PORT) supaya klien tidak bisa memalsukan host.
        $middleware->trustProxies(
            at: require __DIR__.'/cloudflare-ips.php',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Header keamanan + Cache-Control no-store untuk /admin, /ortu, /livewire (06 §5, 08 C7).
        $middleware->web(append: [SecurityHeaders::class]);

        // Halaman publik tanpa sesi/cookie, kecuali /kontak (SEC-48). Paling luar supaya jalan sebelum StartSession.
        $middleware->web(prepend: [StatelessPublicPages::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
