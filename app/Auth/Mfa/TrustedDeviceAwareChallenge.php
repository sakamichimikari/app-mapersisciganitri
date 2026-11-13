<?php

namespace App\Auth\Mfa;

use App\Auth\TrustedDevices;
use App\Models\User;
use Filament\Auth\MultiFactor\Contracts\MultiFactorAuthenticationProvider;
use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Melewati tantangan MFA di perangkat yang sudah diingat (docs 06 §2).
 * Hanya dipakai oleh halaman login kita; middleware lain tetap memakai kelas bawaan.
 */
class TrustedDeviceAwareChallenge extends MultiFactorChallenge
{
    public function getFirstEnabledProvider(Authenticatable $user): ?MultiFactorAuthenticationProvider
    {
        if ($user instanceof User && app(TrustedDevices::class)->isTrusted($user, request())) {
            return null;
        }

        return parent::getFirstEnabledProvider($user);
    }
}
