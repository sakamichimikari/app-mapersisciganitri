<?php

namespace App\Support;

use App\Auth\LoginOtp;

/**
 * Pemeriksaan konfigurasi sebelum/ sesudah deploy (SEC-28). Default `.env.example` sengaja aman untuk
 * pengembangan (debug, mailer log, cookie tanpa Secure); satu baris yang terlupa di produksi langsung
 * membuka celah tanpa peringatan apa pun (OTP tertulis di log, cookie lewat HTTP, backup tanpa enkripsi).
 * Dijalankan oleh `php artisan app:preflight` (dipakai skrip deploy dan jadwal harian).
 */
class ProductionPreflight
{
    /**
     * Daftar masalah (kosong = aman). Pemeriksaan hanya berlaku di produksi; di lingkungan lain kosong.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        if (! app()->isProduction()) {
            return [];
        }

        $problems = [];

        if (config('app.debug')) {
            $problems[] = 'APP_DEBUG=true: halaman error membocorkan konfigurasi dan data. Set APP_DEBUG=false.';
        }

        if (blank(config('app.key'))) {
            $problems[] = 'APP_KEY kosong: kolom terenkripsi (NIK/KK) tidak aman. Jalankan php artisan key:generate (sekali, lalu cadangkan di luar server).';
        }

        if (config('session.secure') !== true) {
            $problems[] = 'SESSION_SECURE_COOKIE harus true: tanpa itu cookie sesi dan perangkat tepercaya bisa lewat HTTP.';
        }

        if (config('session.http_only') !== true) {
            $problems[] = 'SESSION_HTTP_ONLY harus true.';
        }

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            $problems[] = 'MAIL_MAILER masih "'.config('mail.default').'": kode OTP, tautan reset, dan undangan hanya tertulis di log dan tidak terkirim.';
        }

        $from = (string) config('mail.from.address');
        if (! str_ends_with(strtolower($from), '.sch.id')) {
            $problems[] = "MAIL_FROM_ADDRESS ({$from}) harus alamat di domain .sch.id (SPF/DKIM/DMARC; docs 06 §5). Jangan memakai gmail.";
        }

        $key = (string) config('app.blind_index_key');
        if ($key === '' || strlen(base64_decode($key, true) ?: $key) < 32) {
            $problems[] = 'BLIND_INDEX_KEY kosong atau kurang dari 32 byte: pencarian NIK tidak aman/ tidak berfungsi.';
        }

        if (blank(config('backup.backup.password'))) {
            $problems[] = 'BACKUP_ARCHIVE_PASSWORD kosong: backup tidak akan dijalankan (zip tidak terenkripsi).';
        }

        if (blank(config('backup.notifications.mail.to')) || str_contains((string) config('backup.notifications.mail.to'), 'no-reply')) {
            $problems[] = 'BACKUP_NOTIFICATION_EMAIL belum diisi dengan alamat yang dibaca operator: peringatan backup gagal akan hilang.';
        }

        if (config('services.turnstile.secret') === null || config('services.turnstile.secret') === '') {
            $problems[] = 'TURNSTILE_SECRET_KEY kosong: form kontak akan menolak semua kiriman (fail-closed).';
        }

        if (config('security.csp_mode') === 'off') {
            $problems[] = 'CSP_MODE=off: tidak ada Content-Security-Policy. Pakai report-only lalu enforce setelah diuji.';
        }

        if (! in_array(config('session.driver'), ['database', 'file', 'redis'], true)) {
            $problems[] = 'SESSION_DRIVER "'.config('session.driver').'" tidak menyimpan sesi: gunakan database.';
        }

        return $problems;
    }

    /**
     * Peringatan: dilaporkan, tetapi TIDAK menggagalkan preflight/deploy (keputusan Super Admin yang sah).
     *
     * @return list<string>
     */
    public function warnings(): array
    {
        if (! app()->isProduction()) {
            return [];
        }

        $warnings = [];

        if (! app(LoginOtp::class)->enabled()) {
            $warnings[] = 'OTP email saat login MATI: semua akun (termasuk Super Admin) masuk hanya dengan password. Nyalakan sebelum data siswa asli dimasukkan (panel: Sistem > Pengaturan keamanan, atau php artisan app:login-otp on).';
        }

        return $warnings;
    }
}
