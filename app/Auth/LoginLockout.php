<?php

namespace App\Auth;

use App\Audit\AuditLogger;
use App\Models\User;
use App\Notifications\Auth\AccountLocked;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Kunci akun & IP setelah kegagalan login/MFA berturut-turut (docs 06 §2, 08 C6).
 * - Per akun: 10 kegagalan berturut-turut → `locked_until` = +15 menit + email ke pemilik akun.
 * - Per IP: 10 kegagalan dalam 15 menit → IP diblokir sampai jendela habis.
 * Kegagalan = password salah ATAU kode MFA (email/TOTP/pemulihan) salah.
 */
class LoginLockout
{
    public const MAX_FAILURES = 10;

    public const LOCK_MINUTES = 15;

    public function isUserLocked(?User $user): bool
    {
        return $user?->locked_until?->isFuture() ?? false;
    }

    public function minutesUntilUnlocked(User $user): int
    {
        return max(1, (int) ceil(now()->diffInSeconds($user->locked_until, true) / 60));
    }

    public function isIpBlocked(string $ip): bool
    {
        return RateLimiter::tooManyAttempts($this->ipKey($ip), self::MAX_FAILURES);
    }

    public function minutesUntilIpUnblocked(string $ip): int
    {
        return max(1, (int) ceil(RateLimiter::availableIn($this->ipKey($ip)) / 60));
    }

    public function recordFailure(?User $user, string $ip): void
    {
        RateLimiter::hit($this->ipKey($ip), self::LOCK_MINUTES * 60);

        if (! $user) {
            return;
        }

        $key = $this->userKey($user);
        $failures = (int) Cache::get($key, 0) + 1;

        if ($failures < self::MAX_FAILURES) {
            Cache::put($key, $failures, now()->addHour());

            return;
        }

        Cache::forget($key);
        $user->forceFill(['locked_until' => now()->addMinutes(self::LOCK_MINUTES)])->save();
        app(AuditLogger::class)->record('auth.locked', $user, ['menit' => self::LOCK_MINUTES], $user);

        // SEC-14: maks 1 email penguncian per akun per 24 jam. Tanpa ini penyerang yang mengetahui email
        // staf bisa memicu ±96 email/akun/hari dan menghabiskan kuota harian SMTP (OTP tidak terkirim).
        if (RateLimiter::attempt('school:auth:locked-email:'.$user->getKey(), 1, fn () => true, 86400)) {
            rescue(fn () => $user->notify(new AccountLocked(self::LOCK_MINUTES)), report: true);
        }
    }

    public function recordSuccess(User $user): void
    {
        Cache::forget($this->userKey($user));

        if ($user->locked_until !== null) {
            $user->forceFill(['locked_until' => null])->save();
        }
    }

    private function userKey(User $user): string
    {
        return "school:auth:failures:user:{$user->getKey()}";
    }

    private function ipKey(string $ip): string
    {
        return 'school:auth:failures:ip:'.hash('sha256', $ip);
    }
}
