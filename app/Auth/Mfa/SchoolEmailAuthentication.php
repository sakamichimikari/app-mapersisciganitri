<?php

namespace App\Auth\Mfa;

use App\Models\User;
use App\Support\Roles;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use SensitiveParameter;

/**
 * OTP email dengan aturan sekolah di atas provider bawaan Filament (docs 06 §2, 05 §1a):
 * - maks 5 percobaan salah per kode, lalu kode hangus;
 * - jeda kirim 60 detik dan maks 5 kode per jam per akun;
 * - user tidak bisa mematikan/menyalakan OTP email sendiri (tidak ada tombol di profil).
 *
 * Hash, masa berlaku, dan sekali-pakai tetap dari Filament (dikunci oleh test spike).
 */
class SchoolEmailAuthentication extends EmailAuthentication
{
    public const MAX_ATTEMPTS_PER_CODE = 5;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public const MAX_CODES_PER_HOUR = 5;

    /** Masa berlaku kode OTP untuk Super Admin (menit); akun lain mengikuti konfigurasi panel (5). */
    public const SUPER_ADMIN_EXPIRY_MINUTES = 3;

    public function sendCode(HasEmailAuthentication $user): bool
    {
        $id = $this->userKey($user);
        $cooldownKey = "school:otp:cooldown:{$id}";
        $hourlyKey = "school:otp:hourly:{$id}";

        if (RateLimiter::tooManyAttempts($cooldownKey, 1) || RateLimiter::tooManyAttempts($hourlyKey, self::MAX_CODES_PER_HOUR)) {
            return false;
        }

        // Super Admin memegang kunci seluruh sistem dan hanya dijaga password + OTP email, jadi kodenya
        // berlaku lebih singkat. Provider ini dipakai bersama; nilai awal dipulihkan setelah kirim.
        $normalMinutes = $this->getCodeExpiryMinutes();

        if ($user instanceof User && $user->hasRole(Roles::SUPER_ADMIN)) {
            $this->codeExpiryMinutes(self::SUPER_ADMIN_EXPIRY_MINUTES);
        }

        try {
            $sent = parent::sendCode($user);
        } finally {
            $this->codeExpiryMinutes($normalMinutes);
        }

        if (! $sent) {
            return false;
        }

        RateLimiter::hit($cooldownKey, self::RESEND_COOLDOWN_SECONDS);
        RateLimiter::hit($hourlyKey, 3600);
        Cache::forget($this->attemptsKey($user));

        return true;
    }

    public function verifyCode(#[SensitiveParameter] string $code, ?HasEmailAuthentication $user = null): bool
    {
        $user ??= Filament::auth()->user();

        if (! ($user instanceof HasEmailAuthentication && $user instanceof Model && $user instanceof Authenticatable)) {
            return false;
        }

        // SEC-12: percobaan dihitung ATOMIK dan SEBELUM kode diperiksa. Dulu membaca dulu, memeriksa, lalu
        // menulis; sekelompok permintaan paralel semuanya membaca angka lama dan semuanya sempat menebak.
        $attemptsKey = $this->attemptsKey($user);
        Cache::add($attemptsKey, 0, now()->addMinutes($this->getCodeExpiryMinutes() + 1));
        $attempts = (int) Cache::increment($attemptsKey);

        if ($attempts > self::MAX_ATTEMPTS_PER_CODE) {
            return false;
        }

        if (parent::verifyCode($code, $user)) {
            Cache::forget($attemptsKey);

            return true;
        }

        if ($attempts >= self::MAX_ATTEMPTS_PER_CODE) {
            // Kode hangus: user harus meminta kode baru.
            Cache::forget($this->getCodeCacheKey($user));
        }

        return false;
    }

    /** Tidak ada tombol aktif/nonaktif OTP email di halaman profil: OTP email wajib. */
    public function getActions(): array
    {
        return [];
    }

    private function userKey(HasEmailAuthentication $user): string
    {
        return hash('sha256', Filament::getUserScopedAuthIdentifier($user));
    }

    /** @param  Authenticatable&Model&HasEmailAuthentication  $user */
    private function attemptsKey(HasEmailAuthentication $user): string
    {
        return 'school:otp:attempts:'.hash('sha256', $this->getCodeCacheKey($user));
    }
}
