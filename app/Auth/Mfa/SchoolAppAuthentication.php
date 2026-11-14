<?php

namespace App\Auth\Mfa;

use App\Models\User;
use App\Support\Roles;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Aplikasi authenticator (TOTP) untuk guru dan orang tua yang memilihnya, TIDAK untuk Super Admin
 * (keputusan user 14 Nov 2026: Super Admin memakai OTP email saja, seperti guru). Super Admin tidak
 * ditawari TOTP di halaman profil, dan secret TOTP lama (bila ada) tidak lagi dipakai untuk login
 * maupun konfirmasi identitas, jadi OTP email selalu menjadi faktor kedua Super Admin.
 */
class SchoolAppAuthentication extends AppAuthentication
{
    public function isEnabled(Authenticatable $user): bool
    {
        return ! self::isSuperAdmin($user) && parent::isEnabled($user);
    }

    /** @return array<mixed> */
    public function getManagementSchemaComponents(): array
    {
        return self::isSuperAdmin(Filament::auth()->user()) ? [] : parent::getManagementSchemaComponents();
    }

    /** @return array<mixed> */
    public function getActions(): array
    {
        return self::isSuperAdmin(Filament::auth()->user()) ? [] : parent::getActions();
    }

    private static function isSuperAdmin(?Authenticatable $user): bool
    {
        return $user instanceof User && $user->hasRole(Roles::SUPER_ADMIN);
    }
}
