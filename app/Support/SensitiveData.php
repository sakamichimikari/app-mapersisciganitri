<?php

namespace App\Support;

use RuntimeException;

/**
 * NIK/KK: blind index untuk pencarian persis + penyamaran tampilan (docs 06 §4, 08 C5).
 */
final class SensitiveData
{
    /** Hanya angka; NIK/KK selalu 16 digit. */
    public static function normalizeNumber(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits === '' ? null : $digits;
    }

    public static function blindIndex(?string $value): ?string
    {
        $normalized = self::normalizeNumber($value);

        if ($normalized === null) {
            return null;
        }

        $key = (string) config('app.blind_index_key');

        if ($key === '') {
            throw new RuntimeException('BLIND_INDEX_KEY belum diisi di .env (lihat 12-HOW-TO-RUN.md di repo docs).');
        }

        return hash_hmac('sha256', $normalized, base64_decode($key, true) ?: $key);
    }

    /** "3273010101010001" → "3273••••••••0001". */
    public static function mask(?string $value): ?string
    {
        $digits = self::normalizeNumber($value);

        if ($digits === null) {
            return null;
        }

        if (strlen($digits) <= 8) {
            return str_repeat('•', strlen($digits));
        }

        return substr($digits, 0, 4).str_repeat('•', strlen($digits) - 8).substr($digits, -4);
    }
}
