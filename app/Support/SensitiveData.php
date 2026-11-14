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

        $raw = base64_decode($key, true) ?: $key;

        // SEC-33: ruang NIK sempit (kode wilayah + tanggal lahir), jadi kunci lemah membuat blind index
        // di dump database mudah ditebak. Di produksi kunci wajib minimal 32 byte acak.
        if (app()->isProduction() && strlen($raw) < 32) {
            throw new RuntimeException('BLIND_INDEX_KEY terlalu pendek: gunakan 32 byte acak (php -r "echo base64_encode(random_bytes(32));").');
        }

        return hash_hmac('sha256', $normalized, $raw);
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
