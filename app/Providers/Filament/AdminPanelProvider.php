<?php

namespace App\Providers\Filament;

use App\Auth\Mfa\SchoolAppAuthentication;
use App\Auth\Mfa\SchoolEmailAuthentication;
use App\Filament\Account\ConfirmIdentity;
use App\Filament\Account\DevicesAndSessions;
use App\Filament\Account\EditProfile;
use App\Filament\Auth\Login;
use App\Filament\Auth\RequestPasswordReset;
use App\Filament\Pages\Dashboard;
use App\Filament\Support\InitialsAvatarProvider;
use App\Http\Middleware\EnforceSessionTimeouts;
use App\Http\Middleware\RedirectUnauthorizedPanelAccess;
use App\Http\Middleware\SecurityHeaders;
use App\Models\SchoolProfile;
use App\Notifications\Auth\EmailOtpCode;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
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
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/sekolah/theme.css')
            ->login(Login::class) // + kunci akun/IP (docs 06 §2)
            // Lupa password: jawaban seragam (tanpa bocoran akun terdaftar), tautan 30 menit (docs 06 §2).
            ->passwordReset(RequestPasswordReset::class)
            ->profile(EditProfile::class)
            // Avatar inisial lokal: bawaan Filament memuat gambar dari ui-avatars.com (nama terkirim ke pihak ketiga).
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            // SEC-19: model tanpa policy ditolak (bukan diizinkan diam-diam) di panel admin.
            ->strictAuthorization()
            // Staf: OTP email untuk semua akun, termasuk Super Admin (keputusan user 14 Nov 2026). TOTP
            // (dengan kode pemulihan) hanya opsional untuk guru; tidak ditawarkan ke Super Admin
            // (SchoolAppAuthentication). OTP email bisa dimatikan untuk SEMUA akun sekaligus oleh Super Admin
            // (App\Auth\LoginOtp, default mati); tidak ada pengecualian per akun/role/panel.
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
            // Rasa aplikasi di HP: pindah halaman tanpa muat ulang, bisa dipasang (PWA), tab bar bawah.
            ->spa()
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.pwa-head'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.mobile-tabbar'))
            ->navigationGroups(['Akademik', 'Website', 'Kotak masuk', 'Sistem'])
            ->brandLogo(fn () => view('filament.components.brand-logo'))
            ->brandLogoHeight('2.5rem')
            ->brandName(fn (): string => SchoolProfile::current()->name ?: config('app.name'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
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
                Action::make('previewWebsite')
                    ->label('Pratinjau web')
                    ->icon('heroicon-o-eye')
                    ->url(fn (): string => route('pratinjau.mulai'))
                    ->openUrlInNewTab(),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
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
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->authMiddleware([
                Authenticate::class,
                // Idle 30 menit + batas mutlak 12 jam (docs 06 §1, SEC-11).
                EnforceSessionTimeouts::class,
            ]);
    }
}
