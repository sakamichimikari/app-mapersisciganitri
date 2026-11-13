<?php

namespace App\Backup;

use App\Audit\AuditLogger;
use App\Mail\OffsiteBackupStale;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\BackupDestination\BackupDestination;
use Throwable;

/**
 * Salinan backup di luar server (docs 06 §4, SEC-08): zip terenkripsi terbaru dari disk
 * `backups` diunggah ke folder Google Drive sekolah; salinan di Drive yang lebih tua dari
 * masa simpan dihapus. Status terakhir disimpan di file (bukan cache) agar tidak hilang saat
 * `optimize:clear` ketika deploy.
 */
class OffsiteBackup
{
    public const STATUS_FILE = 'backup-offsite-status.json';

    /** Batas umur salinan Drive terbaru sebelum operator diperingatkan. */
    public const MAX_AGE_HOURS = 26;

    private readonly GoogleDriveClient $drive;

    public function __construct(?GoogleDriveClient $drive = null)
    {
        $this->drive = $drive ?? GoogleDriveClient::fromConfig();
    }

    public function isConfigured(): bool
    {
        return $this->drive->isConfigured() && filled(config('services.google_drive.folder_id'));
    }

    /** @return array{uploaded: ?string, deleted: int} */
    public function sync(): array
    {
        $folder = (string) config('services.google_drive.folder_id');
        $newest = BackupDestination::create('backups', (string) config('backup.backup.name'))->newestBackup();

        if ($newest === null) {
            throw new \RuntimeException('Belum ada backup lokal untuk dikirim.');
        }

        $name = basename($newest->path());
        $remote = collect($this->drive->listFiles($folder));
        $uploaded = null;

        if (! $remote->contains('name', $name)) {
            $local = Storage::disk('backups')->path($newest->path());
            $this->drive->upload($local, $name, $folder);
            $uploaded = $name;
        }

        $cutoff = now()->subDays((int) config('backup.cleanup.default_strategy.keep_all_backups_for_days', 30));
        $deleted = 0;

        foreach ($remote as $file) {
            // Jangan pernah menghapus salinan yang baru saja diunggah / yang terbaru.
            if ($file['name'] !== $name && CarbonImmutable::parse($file['createdTime'])->lt($cutoff)) {
                $this->drive->delete($file['id']);
                $deleted++;
            }
        }

        $this->writeStatus(['last_success_at' => now()->toIso8601String(), 'last_file' => $name, 'last_error' => null]);
        app(AuditLogger::class)->record('backup.offsite_synced', null, ['file' => $name, 'diunggah' => (bool) $uploaded, 'dihapus' => $deleted]);

        return ['uploaded' => $uploaded, 'deleted' => $deleted];
    }

    /** Dipanggil scheduler: tidak melempar error, tapi mencatat & memperingatkan operator. */
    public function syncSafely(): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        try {
            $this->sync();
        } catch (Throwable $e) {
            $this->writeStatus([...$this->status(), 'last_error' => mb_substr($e->getMessage(), 0, 300), 'last_error_at' => now()->toIso8601String()]);
            report($e);
        }
    }

    /** Peringatkan operator bila salinan Drive terbaru terlalu tua (dipanggil harian). */
    public function monitor(): bool
    {
        if (! $this->isConfigured() || ! $this->isStale()) {
            return true;
        }

        $to = config('backup.notifications.mail.to');

        if (filled($to)) {
            $status = $this->status();
            Mail::to($to)->send(new OffsiteBackupStale($status['last_success_at'] ?? null, $status['last_error'] ?? null));
        }

        return false;
    }

    public function isStale(): bool
    {
        $last = $this->status()['last_success_at'] ?? null;

        return $last === null || CarbonImmutable::parse($last)->lt(now()->subHours(self::MAX_AGE_HOURS));
    }

    /** @return array<string, mixed> */
    public function status(): array
    {
        $disk = Storage::disk('local');

        return $disk->exists(self::STATUS_FILE) ? (json_decode($disk->get(self::STATUS_FILE), true) ?: []) : [];
    }

    /** @param  array<string, mixed>  $status */
    private function writeStatus(array $status): void
    {
        Storage::disk('local')->put(self::STATUS_FILE, json_encode($status, JSON_PRETTY_PRINT));
    }
}
