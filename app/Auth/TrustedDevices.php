<?php

namespace App\Auth;

use App\Audit\AuditLogger;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Support\Roles;
use App\Support\UserAgent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * "Ingat perangkat ini" (docs 06 §2, keputusan S3): guru/staf 7 hari, ortu 30 hari,
 * Super Admin tidak boleh. Token acak di cookie (HttpOnly, terenkripsi oleh Laravel),
 * di database hanya hash-nya. Durasi selalu dihitung ulang dari role SAAT INI, jadi
 * user yang dinaikkan menjadi Super Admin langsung kehilangan perangkat tepercayanya.
 */
class TrustedDevices
{
    public const STAFF_DAYS = 7;

    public const PARENT_DAYS = 30;

    public function durationDaysFor(User $user): int
    {
        return match (true) {
            $user->hasRole(Roles::SUPER_ADMIN) => 0,
            $user->hasAnyRole(Roles::STAFF) => self::STAFF_DAYS,
            $user->hasRole(Roles::ORTU) => self::PARENT_DAYS,
            default => 0,
        };
    }

    public function isTrusted(User $user, Request $request): bool
    {
        $days = $this->durationDaysFor($user);
        $token = $request->cookie($this->cookieName($user));

        if ($days === 0 || ! is_string($token) || $token === '') {
            return false;
        }

        $device = TrustedDevice::query()
            ->active()
            ->where('user_id', $user->getKey())
            ->where('token_hash', hash('sha256', $token))
            ->where('created_at', '>', now()->subDays($days))
            ->first();

        if (! $device) {
            return false;
        }

        $device->forceFill(['last_used_at' => now()])->save();

        return true;
    }

    public function trust(User $user, Request $request): ?TrustedDevice
    {
        $days = $this->durationDaysFor($user);

        if ($days === 0) {
            return null;
        }

        $token = Str::random(64);

        $device = TrustedDevice::create([
            'user_id' => $user->getKey(),
            'token_hash' => hash('sha256', $token),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'ip_prefix' => $this->ipPrefix((string) $request->ip()),
            'last_used_at' => now(),
            'expires_at' => now()->addDays($days),
        ]);

        app(AuditLogger::class)->record('device.trusted', $user, ['perangkat' => UserAgent::describe($request->userAgent()), 'hari' => $days], $user);

        Cookie::queue(Cookie::make(
            name: $this->cookieName($user),
            value: $token,
            minutes: $days * 24 * 60,
            secure: (bool) config('session.secure', $request->isSecure()),
            httpOnly: true,
            sameSite: 'lax',
        ));

        return $device;
    }

    public function revoke(TrustedDevice $device): void
    {
        $device->forceFill(['revoked_at' => now()])->save();

        app(AuditLogger::class)->record('device.revoked', $device->user, ['perangkat' => UserAgent::describe($device->user_agent)]);
    }

    public function revokeAll(User $user): void
    {
        $count = TrustedDevice::query()
            ->where('user_id', $user->getKey())
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        if ($count > 0) {
            app(AuditLogger::class)->record('device.revoked', $user, ['perangkat' => "semua ({$count})"]);
        }
    }

    public function cookieName(User $user): string
    {
        return 'mapersis_device_'.substr(hash('sha256', 'user:'.$user->getKey()), 0, 16);
    }

    /** Simpan sebagian IP saja (cukup untuk dikenali pemilik, tidak untuk melacak). */
    public function ipPrefix(string $ip): string
    {
        if (str_contains($ip, ':')) {
            return implode(':', array_slice(explode(':', $ip), 0, 3)).':…';
        }

        $parts = explode('.', $ip);

        return count($parts) === 4 ? "{$parts[0]}.{$parts[1]}.{$parts[2]}.x" : $ip;
    }
}
