<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Public\SiteController;
use App\Http\Controllers\Public\SitemapController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman website publik tanpa sesi dan tanpa cookie (SEC-48, docs 08 §6): satu pengunjung/bot
 * tidak boleh membuat baris di tabel `sessions`, dan respons tanpa `Set-Cookie` bisa di-cache CDN.
 *
 * Dipasang paling luar di grup `web`, jadi berjalan sebelum StartSession: sesi dialihkan ke driver
 * `array` (hanya hidup selama request, tidak menulis ke database), dan semua cookie yang ditambahkan
 * middleware di dalamnya (sesi, XSRF) dibuang dari respons. Halaman kontak (form Livewire butuh
 * sesi + CSRF) dan rute lain di luar website publik dibiarkan seperti biasa.
 */
class StatelessPublicPages
{
    /** Nama rute publik yang tetap memakai sesi biasa. */
    private const STATEFUL_ROUTES = ['kontak'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isStatelessPage($request)) {
            return $next($request);
        }

        config(['session.driver' => 'array']);

        $response = $next($request);

        foreach ($response->headers->getCookies() as $cookie) {
            $response->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());
        }

        return $response;
    }

    private function isStatelessPage(Request $request): bool
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return false;
        }

        $route = $request->route();

        if ($route === null || in_array($route->getName(), self::STATEFUL_ROUTES, true)) {
            return false;
        }

        $controller = $route->getController();

        return $controller instanceof SiteController || $controller instanceof SitemapController;
    }
}
