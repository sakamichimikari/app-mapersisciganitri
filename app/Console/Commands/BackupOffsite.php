<?php

namespace App\Console\Commands;

use App\Backup\OffsiteBackup;
use Illuminate\Console\Command;
use Throwable;

/** Kirim backup terbaru ke Google Drive sekolah sekarang (juga dijalankan otomatis tiap malam). */
class BackupOffsite extends Command
{
    protected $signature = 'backup:offsite';

    protected $description = 'Unggah backup terbaru ke Google Drive sekolah dan hapus salinan Drive yang lebih tua dari masa simpan';

    public function handle(OffsiteBackup $offsite): int
    {
        if (! $offsite->isConfigured()) {
            $this->error('Google Drive belum diatur. Lihat 13-DEPLOY §11 (php artisan backup:google-auth).');

            return self::FAILURE;
        }

        try {
            $result = $offsite->sync();
        } catch (Throwable $e) {
            $this->error('Gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info($result['uploaded'] ? "Terkirim: {$result['uploaded']}" : 'Backup terbaru sudah ada di Google Drive.');
        $this->line("Salinan lama yang dihapus dari Drive: {$result['deleted']}");

        return self::SUCCESS;
    }
}
