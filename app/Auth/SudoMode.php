<?php

namespace App\Auth;

use App\Audit\AuditLogger;
use App\Filament\Account\ConfirmIdentity;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;

/**
 * Sudo mode (docs 06 §3, 05 §1a, 08 C4): aksi sensitif butuh konfirmasi ulang
 * password + kode verifikasi, berlaku 10 menit. BERLAKU JUGA untuk Super Admin:
 * Shield memberi Super Admin semua izin lewat Gate::before, jadi pengecekan ini
 * sengaja tidak lewat Policy.
 */
class SudoMode
{
    public const MINUTES = 10;

    private const SESSION_KEY = 'school.sudo';

    public function isActive(?User $user = null): bool
    {
        $user ??= Filament::auth()->user();
        $state = session(self::SESSION_KEY);

        return $user instanceof User
            && is_array($state)
            && ($state['user_id'] ?? null) === $user->getKey()
            && ($state['confirmed_at'] ?? 0) > now()->subMinutes(self::MINUTES)->getTimestamp();
    }

    public function confirm(User $user): void
    {
        session()->put(self::SESSION_KEY, [
            'user_id' => $user->getKey(),
            'confirmed_at' => now()->getTimestamp(),
        ]);

        app(AuditLogger::class)->record('auth.sudo_confirmed', $user, null, $user);
    }

    public function forget(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Pasang di aksi sensitif (hapus, ekspor, lihat NIK, dll.). Bila belum dikonfirmasi, aksi
     * dibatalkan dan user diberi tombol menuju halaman konfirmasi.
     *
     * Diperiksa DUA kali: saat aksi dibuka (mount) dan saat dijalankan (before). Pemeriksaan saat
     * dibuka penting untuk aksi yang menampilkan data di isi modal (mis. NIK lengkap), karena
     * isi modal sudah dirender sebelum tombol apa pun ditekan.
     * Panggil guard() SETELAH fillForm()/mountUsing() agar tidak tertimpa.
     *
     * `before()` milik Filament hanya menyimpan SATU callback, jadi guard() menggantikan `before()`
     * yang sudah dipasang. Pemeriksaan tambahan (mis. "tolak hapus bila sudah ada data", SEC-17) harus
     * lewat `$afterConfirmed`: dijalankan setelah konfirmasi identitas lolos, dengan `$action` dan
     * `$record` tersedia seperti pada closure Filament biasa.
     */
    public static function guard(Action $action, ?Closure $afterConfirmed = null): Action
    {
        $originalMount = $action->getMountUsing();

        return $action
            ->mountUsing(function (Action $action, ?Schema $schema = null) use ($originalMount) {
                self::haltUnlessConfirmed();

                return $action->evaluate($originalMount, ['schema' => $schema, 'form' => $schema]);
            })
            ->before(function (Action $action) use ($afterConfirmed): void {
                self::haltUnlessConfirmed();

                if ($afterConfirmed) {
                    $action->evaluate($afterConfirmed);
                }
            });
    }

    private static function haltUnlessConfirmed(): void
    {
        if (app(self::class)->isActive()) {
            return;
        }

        self::notifyConfirmationNeeded((string) request()->header('Referer'));

        throw new Halt;
    }

    public static function notifyConfirmationNeeded(?string $backUrl = null): void
    {
        Notification::make()
            ->title('Konfirmasi identitas dulu')
            ->body('Untuk perubahan penting seperti ini, masukkan lagi password dan kode verifikasi Anda. Setelah itu Anda bebas melanjutkan selama '.self::MINUTES.' menit.')
            ->warning()
            ->persistent()
            ->actions([
                Action::make('confirmIdentity')
                    ->label('Konfirmasi sekarang')
                    ->button()
                    ->url(ConfirmIdentity::getUrl(filled($backUrl) ? ['back' => $backUrl] : [])),
            ])
            ->send();
    }
}
