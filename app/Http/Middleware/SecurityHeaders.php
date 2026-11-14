<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\HeaderBag;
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

        $this->contentSecurityPolicy($headers);

        $first = explode('/', trim($request->path(), '/'))[0] ?? '';

        if (in_array($first, self::PRIVATE_PREFIXES, true)) {
            $headers->set('Cache-Control', 'no-store, private');
            $headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    /**
     * CSP (SEC-10). Alpine.js (dibawa Livewire; dipakai menu, carousel, dan seluruh Filament) mengevaluasi
     * ekspresi di atribut HTML, jadi `unsafe-eval` dan `unsafe-inline` untuk script belum bisa dilepas
     * tanpa membangun ulang dengan Alpine versi CSP; yang dikunci: sumber script/koneksi/frame pihak
     * ketiga (hanya Cloudflare Turnstile), `object-src`, `base-uri`, `form-action`, dan `frame-ancestors`.
     * Nilai `report-only` (default) tidak memblokir apa pun; ubah `CSP_MODE=enforce` setelah diuji.
     */
    private function contentSecurityPolicy(HeaderBag $headers): void
    {
        $mode = (string) config('security.csp_mode', 'report-only');

        if (! in_array($mode, ['report-only', 'enforce'], true)) {
            return;
        }

        $policy = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://challenges.cloudflare.com",
            "style-src 'self' 'unsafe-inline'",
            // Tanpa `https:` umum: gambar hanya dari situs ini (avatar inisial lokal berupa data-URI).
            // Gambar eksternal di isi berita (mis. pixel pelacak pihak ketiga) ikut terblokir.
            "img-src 'self' data: blob:",
            // Plugin pengecil gambar FilePond memakai Web Worker dari blob: (temuan uji browser: tanpa ini
            // `new Worker(blob:)` diblokir di mode enforce dan unggah foto rusak). Jatuh ke script-src bila tidak ada.
            "worker-src 'self' blob:",
            "font-src 'self' data:",
            "connect-src 'self' https://challenges.cloudflare.com",
            'frame-src https://challenges.cloudflare.com',
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);

        $headers->set($mode === 'enforce' ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only', $policy);
    }
}
