<?php

namespace App\Filament\Pages;

use App\Auth\LoginOtp;
use App\Auth\SudoMode;
use App\Models\User;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Pengaturan keamanan, HANYA Super Admin (dicek lewat role, bukan izin, supaya tidak bisa diberikan ke
 * role lain lewat menu Peran). Saat ini berisi saklar OTP email saat login (App\Auth\LoginOtp).
 */
class SecuritySettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Pengaturan keamanan';

    protected static ?string $title = 'Pengaturan keamanan';

    protected static ?string $slug = 'pengaturan-keamanan';

    protected string $view = 'filament.pages.security-settings';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole(Roles::SUPER_ADMIN);
    }

    public function otpEnabled(): bool
    {
        return app(LoginOtp::class)->enabled();
    }

    public function lastChangeText(): ?string
    {
        $change = app(LoginOtp::class)->lastChange();

        if ($change === null) {
            return null;
        }

        return 'Terakhir diubah '.$change->updated_at->translatedFormat('l, j F Y H.i')
            .' oleh '.($change->updater?->name ?? 'pengelola server').'.';
    }

    /**
     * Dua aksi dengan arah TETAP (bukan "balik keadaan sekarang"), supaya konfirmasi "nyalakan" tidak
     * pernah mematikan saklar bila Super Admin lain sudah mengubahnya lebih dulu (temuan review OTP-3).
     */
    public function enableOtpAction(): Action
    {
        return SudoMode::guard(
            Action::make('enableOtp')
                ->label('Nyalakan OTP login')
                ->icon(Heroicon::OutlinedLockClosed)
                ->requiresConfirmation()
                ->modalHeading('Nyalakan OTP login?')
                ->modalDescription('Setelah ini setiap akun harus memasukkan kode dari email setelah password, dan semua orang lain yang sedang masuk akan dikeluarkan. Pastikan email sekolah sudah bisa terkirim (coba fitur "Lupa password" ke akun Anda sendiri). Kalau email tidak terkirim, tidak ada yang bisa masuk sampai pengelola server mematikannya lagi.')
                ->modalSubmitActionLabel('Ya, nyalakan')
                ->action(fn () => $this->applySwitch(true)),
        );
    }

    public function disableOtpAction(): Action
    {
        return SudoMode::guard(
            Action::make('disableOtp')
                ->label('Matikan OTP login')
                ->icon(Heroicon::OutlinedLockOpen)
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Matikan OTP login?')
                ->modalDescription('Semua akun, termasuk Super Admin, akan bisa masuk hanya dengan password. Data siswa hanya dijaga oleh password. Semua Super Admin akan diberi tahu lewat email.')
                ->modalSubmitActionLabel('Ya, matikan')
                ->action(fn () => $this->applySwitch(false)),
        );
    }

    /** Bukan method publik: Livewire bisa memanggil method publik langsung dari browser (lewati sudo). */
    protected function applySwitch(bool $target): void
    {
        /** @var User $user */
        $user = Filament::auth()->user();

        if (! app(LoginOtp::class)->set($target, $user, 'panel', session()->getId())) {
            Notification::make()
                ->title($target ? 'OTP login sudah menyala' : 'OTP login sudah mati')
                ->body('Tidak ada yang diubah.')
                ->info()
                ->send();

            return;
        }

        Notification::make()
            ->title($target ? 'OTP login dinyalakan' : 'OTP login dimatikan')
            ->body($target ? 'Login berikutnya akan meminta kode dari email. Pengguna lain yang sedang masuk sudah dikeluarkan.' : 'Login berikutnya cukup dengan password.')
            ->{$target ? 'success' : 'warning'}()
            ->send();
    }
}
