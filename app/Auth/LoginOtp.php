<?php

namespace App\Auth;

use App\Audit\AuditLogger;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Auth\LoginOtpChanged;
use App\Support\Roles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Saklar global OTP email saat login (keputusan user 14 Nov 2026):
 * - satu saklar untuk semua akun di kedua panel, termasuk Super Admin;
 * - default MATI sampai Super Admin menyalakannya (config `security.login_otp_default`);
 * - hanya Super Admin yang bisa mengubah (halaman "Pengaturan keamanan", wajib konfirmasi identitas),
 *   atau pengelola server lewat `php artisan app:login-otp` (pemulihan bila email bermasalah);
 * - selama mati, app:preflight dan beranda Super Admin memberi peringatan.
 *
 * Yang TIDAK diatur saklar ini: TOTP yang dipilih sendiri oleh guru/ortu (tetap diminta bila aktif) dan
 * kode aktivasi akun orang tua (verifikasi kepemilikan email, bukan faktor login).
 */
class LoginOtp
{
    public const KEY = 'login_otp_enabled';

    public function enabled(): bool
    {
        try {
            $raw = Setting::where('key', self::KEY)->value('value');
        } catch (Throwable $e) {
            // Default hanya bila tabelnya memang belum ada (deploy pertama, sebelum migrate). Error lain
            // (hak akses DB, lock, koneksi) GAGAL TERTUTUP: OTP dianggap menyala, supaya gangguan baca
            // tidak diam-diam mematikan faktor kedua (temuan review OTP-1).
            if (! $this->tableExists()) {
                return $this->defaultValue();
            }

            report($e);

            return true;
        }

        if ($raw === null) {
            return $this->defaultValue();
        }

        // Lewat Eloquent nilainya sudah di-cast JSON → bool; hanya `true` yang berarti menyala.
        return $raw === true || (is_string($raw) && json_decode($raw) === true);
    }

    public function lastChange(): ?Setting
    {
        try {
            return Setting::with('updater')->where('key', self::KEY)->first();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  string  $via  'panel' atau 'cli'
     * @return bool true bila nilainya berubah
     */
    public function set(bool $enabled, ?User $actor, string $via = 'panel', ?string $keepSessionId = null): bool
    {
        if ($enabled === $this->enabled() && $this->lastChange() !== null) {
            return false;
        }

        Setting::updateOrCreate(['key' => self::KEY], ['value' => $enabled, 'updated_by' => $actor?->getKey()]);

        // Sesi yang dibuat saat OTP mati hanya bermodal password. Saat OTP dinyalakan, semua sesi lain
        // dicabut agar setiap orang masuk ulang dengan kode (temuan review OTP-2).
        $revoked = $enabled ? $this->revokeSessionsExcept($keepSessionId) : 0;

        app(AuditLogger::class)->record(
            $enabled ? 'security.login_otp_enabled' : 'security.login_otp_disabled',
            null,
            ['via' => $via, 'sesi_dicabut' => $revoked],
            $actor,
        );

        // Semua Super Admin diberi tahu (tanpa tautan), supaya perubahan yang tidak mereka lakukan ketahuan.
        // Dikirim langsung (bukan antrean), sama seperti OTP: ini peringatan keamanan.
        rescue(fn () => Notification::sendNow(
            User::role(Roles::SUPER_ADMIN)->get(),
            new LoginOtpChanged($enabled, $actor?->name ?? 'pengelola server (perintah artisan)', now()->translatedFormat('l, j F Y H.i')),
        ), report: true);

        return true;
    }

    private function revokeSessionsExcept(?string $keepSessionId): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::table(config('session.table', 'sessions'))
            ->when($keepSessionId, fn ($query) => $query->where('id', '!=', $keepSessionId))
            ->delete();
    }

    private function defaultValue(): bool
    {
        return (bool) config('security.login_otp_default', false);
    }

    private function tableExists(): bool
    {
        try {
            return Schema::hasTable('settings');
        } catch (Throwable) {
            // Database tidak bisa dihubungi sama sekali: login juga tidak akan jalan; gagal tertutup.
            return true;
        }
    }
}
