<?php

namespace App\Providers\Filament;

use App\Auth\Mfa\SchoolAppAuthentication;
use App\Auth\Mfa\SchoolEmailAuthentication;
use App\Filament\Account\ConfirmIdentity;
use App\Filament\Account\DevicesAndSessions;
use App\Filament\Account\EditProfile;
use App\Filament\Auth\Login;
use App\Filament\Auth\RequestPasswordReset;
use App\Filament\Ortu\Pages\ActivateAccount;
use App\Filament\Ortu\Pages\Dashboard;
use App\Filament\Support\InitialsAvatarProvider;
use App\Http\Middleware\EnforceSessionTimeouts;
use App\Http\Middleware\RedirectUnauthorizedPanelAccess;
use App\Http\Middleware\SecurityHeaders;
use App\Models\SchoolProfile;
use App\Notifications\Auth\EmailOtpCode;
use Filament\Actions\Action;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class OrtuPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('ortu')
            ->path('ortu')
            ->viteTheme('resources/css/filament/sekolah/theme.css')
            ->login(Login::class) // + kunci akun/IP (docs 06 §2)
            // Lupa password: jawaban seragam (tanpa bocoran akun terdaftar), tautan 30 menit (docs 06 §2).
            ->passwordReset(RequestPasswordReset::class)
            // Aktivasi akun dari undangan, bisa dibuka tanpa login (docs 06 §1).
            ->routes(fn () => Route::get('aktivasi/{token}', ActivateAccount::class)
                ->middleware('throttle:30,1')
                ->name('aktivasi'))
            ->profile(EditProfile::class)
            // Avatar inisial lokal: bawaan Filament memuat gambar dari ui-avatars.com (nama terkirim ke pihak ketiga).
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            // Ortu: cukup OTP email (docs 06 §2). Masa berlaku 5 menit (default Filament 4).
            // SEC-01: kedua panel memakai guard dan sesi yang sama, jadi setiap akun HARUS punya faktor
            // kedua di sini juga. OTP email mengikuti satu saklar global untuk semua akun (App\Auth\LoginOtp,
            // sama dengan panel admin); TOTP opsional dan tidak ditawarkan ke Super Admin (SchoolAppAuthentication).
            ->multiFactorAuthentication([
                SchoolAppAuthentication::make()->recoverable(),
                SchoolEmailAuthentication::make()
                    ->codeExpiryMinutes(5)
                    // Dikirim langsung, bukan lewat queue (docs 05 §1).
                    ->codeNotification(EmailOtpCode::class),
            ])
            ->colors([
                'primary' => Color::hex('#1f7049'), // hijau madrasah, sama dengan website publik
            ])
            ->font('Plus Jakarta Sans Variable', provider: LocalFontProvider::class) // dibundel di tema, tanpa request ke luar
            ->brandLogo(fn () => view('filament.components.brand-logo'))
            ->brandLogoHeight('2.5rem')
            ->brandName(fn (): string => SchoolProfile::current()->name ?: config('app.name'))
            // Rasa aplikasi di HP: pindah halaman tanpa muat ulang, bisa dipasang (PWA), tab bar bawah.
            ->spa()
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.pwa-head'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.mobile-tabbar'))
            ->discoverResources(in: app_path('Filament/Ortu/Resources'), for: 'App\Filament\Ortu\Resources')
            ->discoverPages(in: app_path('Filament/Ortu/Pages'), for: 'App\Filament\Ortu\Pages')
            ->pages([
                Dashboard::class,
                DevicesAndSessions::class,
                ConfirmIdentity::class,
            ])
            ->userMenuItems([
                Action::make('devicesAndSessions')
                    ->label('Perangkat & sesi')
                    ->icon('heroicon-o-device-phone-mobile')
                    ->url(fn (): string => DevicesAndSessions::getUrl()),
            ])
            ->discoverWidgets(in: app_path('Filament/Ortu/Widgets'), for: 'App\Filament\Ortu\Widgets')
            ->widgets([])
            ->middleware([
                // Route panel Filament tidak melewati grup `web`, jadi header keamanan dipasang di sini (SEC-09).
                SecurityHeaders::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                RedirectUnauthorizedPanelAccess::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                // Idle 2 jam + batas mutlak 12 jam (docs 06 §1, SEC-11).
                EnforceSessionTimeouts::class,
            ]);
    }
}
