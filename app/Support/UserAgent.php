<?php

namespace App\Support;

/** Label perangkat yang mudah dipahami, mis. "Chrome di Android". Sengaja sederhana. */
final class UserAgent
{
    public static function describe(?string $ua): string
    {
        if (blank($ua)) {
            return 'Perangkat tidak dikenal';
        }

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/'), str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Browser',
        };

        $os = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X'), str_contains($ua, 'Macintosh') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => null,
        };

        return $os ? "{$browser} di {$os}" : $browser;
    }

    public static function isMobile(?string $ua): bool
    {
        return (bool) preg_match('/Android|iPhone|iPad|Mobile/i', (string) $ua);
    }
}
