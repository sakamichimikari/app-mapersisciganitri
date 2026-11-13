<?php

namespace App\Support;

/**
 * Tautan yang diketik admin dan dirender sebagai `href` (SEC-02). Blade meng-escape tanda kutip tetapi
 * TIDAK memblokir skema berbahaya seperti `javascript:` atau `data:`. Yang diizinkan hanya:
 * - path di website ini (`/spmb`), bukan `//host` atau `/\host` (protocol-relative / open redirect);
 * - alamat `https://…` penuh.
 */
final class SafeUrl
{
    /** Pola untuk `->regex()` di form maupun pengecekan model. */
    public const PATTERN = '/^(\/(?![\/\\\\])[^\s\\\\\x00-\x1f]*|https:\/\/[^\s\\\\\x00-\x1f]+)$/i';

    public static function isSafe(?string $url): bool
    {
        return is_string($url) && preg_match(self::PATTERN, $url) === 1;
    }

    /** Kembalikan URL apa adanya bila aman, selain itu null (tombol tidak ditampilkan). */
    public static function sanitize(?string $url): ?string
    {
        $url = is_string($url) ? trim($url) : null;

        return self::isSafe($url) ? $url : null;
    }
}
