<?php

use App\Academic\GuardianInvitations;
use App\Academic\Promotion;
use App\Backup\OffsiteBackup;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\ContactMessage;
use App\Models\Invitation;
use App\Support\PrivateFileSweeper;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

/*
| Jadwal tugas otomatis (docs 05 §5). Di produksi (shared hosting) dijalankan oleh SATU
| entri cron cPanel:  * * * * * cd ~/app && php artisan schedule:run >> /dev/null 2>&1
| Di lokal: `php artisan schedule:work` (atau jalankan perintahnya manual).
*/

// Proses antrean email & tugas latar tanpa worker yang terus hidup (cocok untuk shared hosting).
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();

// Undangan portal orang tua: kirim bertahap, maks 200/hari (06 §5).
Schedule::call(fn () => app(GuardianInvitations::class)->sendQueued())
    ->name('kirim-undangan-ortu')->everyTenMinutes()->withoutOverlapping();

// Retensi: audit log > 2 tahun (keputusan #13) dan pesan kontak > 1 tahun (06 §4, janji di kebijakan
// privasi). SEC-26: ContactMessage::prunable() sudah ada tetapi sebelumnya tidak pernah dijadwalkan.
Schedule::command('model:prune', ['--model' => [AuditLog::class, ContactMessage::class, Invitation::class]])->daily()->at('02:30');

// File lampiran pengajuan yang tidak dirujuk baris mana pun (mis. unggahan lalu formulir ditinggalkan,
// atau pengajuan terhapus) dibuang setelah 1 hari (SEC-27): isinya foto KK dengan NIK keluarga.
Schedule::call(fn () => app(PrivateFileSweeper::class)->sweepChangeRequestAttachments())
    ->name('bersihkan-lampiran-yatim')->daily()->at('02:52');

// Backup harian terenkripsi (docs 06 §4): hapus yang > 30 hari, buat baru, lalu cek kesehatan
// (email ke BACKUP_NOTIFICATION_EMAIL hanya bila gagal / backup terlalu tua).
Schedule::command('backup:clean')->daily()->at('01:00');
Schedule::command('backup:run')->daily()->at('01:30');
Schedule::command('backup:monitor')->daily()->at('03:00');

// Salinan off-site ke Google Drive sekolah (06 §4, SEC-08) + peringatan bila > 26 jam tidak terkirim.
Schedule::call(fn () => app(OffsiteBackup::class)->syncSafely())
    ->name('backup-ke-google-drive')->daily()->at('02:15')->withoutOverlapping();
Schedule::call(fn () => app(OffsiteBackup::class)->monitor())
    ->name('cek-backup-google-drive')->daily()->at('03:05');

// File impor Excel yang tertinggal (mis. browser ditutup sebelum "Batal") berisi data siswa:
// hapus yang berumur > 1 hari (08 C14, §5).
Schedule::call(function (): void {
    $disk = Storage::disk('local');
    collect($disk->files('imports'))
        ->filter(fn (string $file) => $disk->lastModified($file) < now()->subDay()->getTimestamp())
        ->each(fn (string $file) => $disk->delete($file));
})->name('bersihkan-file-impor')->daily()->at('02:50');

// Lampiran pengajuan (mis. foto KK) dihapus 30 hari setelah pengajuan diputuskan (05 §5, 08 §5).
Schedule::call(function (): void {
    ChangeRequest::whereIn('status', ['disetujui', 'ditolak'])
        ->whereNotNull('attachment')
        ->where('reviewed_at', '<', now()->subDays(30))
        ->each(function (ChangeRequest $request): void {
            Storage::disk('local')->delete($request->attachment);
            $request->update(['attachment' => null]);
        });
})->name('hapus-lampiran-pengajuan')->daily()->at('02:55');

// Pemeriksaan konfigurasi keamanan produksi tiap hari (SEC-28); kegagalan dicatat sebagai critical di log
// (tanpa data pribadi) supaya satu baris .env yang salah tidak berlalu tanpa jejak.
Schedule::command('app:preflight')->daily()->at('06:00')
    ->onFailure(fn () => Log::critical('Preflight keamanan produksi GAGAL. Jalankan "php artisan app:preflight" untuk daftar masalahnya.'));

// Bersihkan token reset password yang kedaluwarsa.
Schedule::command('auth:clear-resets')->daily()->at('02:40');

// Akses portal ortu berakhir 1 tahun setelah anak lulus/pindah; akun ortu tanpa anak aktif
// kehilangan role ortu (05 §5, 08 C11).
Schedule::call(fn () => app(Promotion::class)->revokeAlumniAccess())
    ->name('cabut-akses-ortu-alumni')->monthlyOn(1, '03:10');
