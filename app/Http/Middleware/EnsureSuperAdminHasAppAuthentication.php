<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Roles;
use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Super Admin wajib memakai aplikasi authenticator (TOTP) + kode pemulihan (docs 06 §2, 08 C3).
 * `requiresMultiFactorAuthentication()` bawaan Filament hanya bisa untuk seluruh panel,
 * jadi aturan per role dibuat di sini. Sebelum TOTP aktif, Super Admin hanya boleh
 * membuka halaman profil (untuk memasang TOTP) dan logout.
 */
class EnsureSuperAdminHasAppAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $user->hasRole(Roles::SUPER_ADMIN) || filled($user->getAppAuthenticationSecret())) {
            return $next($request);
        }

        if ($request->routeIs('filament.*.auth.profile', 'filament.*.auth.logout')) {
            return $next($request);
        }

        Notification::make()
            ->title('Aktifkan aplikasi authenticator dulu')
            ->body('Akun Super Admin wajib memakai aplikasi authenticator (misalnya Google Authenticator). Pasang di bagian "Autentikasi multi-faktor" di bawah, lalu simpan kode pemulihannya di tempat aman.')
            ->warning()
            ->persistent()
            ->send();

        return redirect()->to(Filament::getProfileUrl());
    }
}
