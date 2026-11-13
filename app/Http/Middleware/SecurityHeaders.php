<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua halaman (docs 06 §5) + larangan cache untuk halaman privat
 * (08 C7: respons panel/portal tidak boleh disimpan CDN/browser lalu terlihat orang lain).
 */
class SecurityHeaders
{
    /** Awalan path yang berisi data privat. */
    private const PRIVATE_PREFIXES = ['admin', 'ortu', 'livewire'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        if ($request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $first = explode('/', trim($request->path(), '/'))[0] ?? '';

        if (in_array($first, self::PRIVATE_PREFIXES, true)) {
            $headers->set('Cache-Control', 'no-store, private');
            $headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
