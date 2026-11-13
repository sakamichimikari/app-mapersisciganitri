<?php

namespace App\Console\Commands;

use App\Backup\GoogleDriveClient;
use Illuminate\Console\Command;

/**
 * Sekali saja saat pemasangan (13-DEPLOY §11): sambungkan akun Google sekolah, lalu buat folder
 * backup. Hasilnya (refresh token + id folder) ditempel ke .env. Tidak menyimpan apa pun sendiri.
 */
class GoogleDriveAuth extends Command
{
    protected $signature = 'backup:google-auth';

    protected $description = 'Sambungkan Google Drive sekolah untuk salinan backup (sekali saat pemasangan)';

    public function handle(): int
    {
        $clientId = config('services.google_drive.client_id');
        $secret = config('services.google_drive.client_secret');

        if (blank($clientId) || blank($secret)) {
            $this->error('Isi dulu GOOGLE_DRIVE_CLIENT_ID dan GOOGLE_DRIVE_CLIENT_SECRET di .env, lalu jalankan: php artisan optimize:clear');

            return self::FAILURE;
        }

        $drive = new GoogleDriveClient($clientId, $secret);

        $this->line('1. Buka alamat ini di browser, MASUK DENGAN AKUN GOOGLE SEKOLAH, lalu setujui:');
        $this->newLine();
        $this->line($drive->authorizationUrl());
        $this->newLine();
        $this->line('2. Browser akan membuka halaman 127.0.0.1 yang gagal dimuat. Itu normal.');
        $this->line('   Salin nilai "code=" dari alamat di browser (sampai sebelum tanda &).');

        $code = trim((string) $this->secret('Tempel kodenya di sini'));
        if ($code === '') {
            $this->error('Kode kosong.');

            return self::FAILURE;
        }

        $refreshToken = $drive->exchangeCode(urldecode($code));
        $connected = new GoogleDriveClient($clientId, $secret, $refreshToken);

        $folderId = config('services.google_drive.folder_id');
        if (blank($folderId)) {
            $folderId = $connected->createFolder('Backup Website '.config('app.name'));
            $this->info('Folder backup dibuat di Google Drive sekolah.');
        }

        $this->newLine();
        $this->line('3. Tambahkan/ubah baris berikut di .env, lalu jalankan: php artisan optimize');
        $this->newLine();
        $this->line('GOOGLE_DRIVE_REFRESH_TOKEN='.$refreshToken);
        $this->line('GOOGLE_DRIVE_FOLDER_ID='.$folderId);
        $this->newLine();
        $this->warn('Token di atas setara kunci folder backup: jangan dibagikan, jangan disimpan di chat/email.');
        $this->line('4. Uji: php artisan backup:run && php artisan backup:offsite');

        return self::SUCCESS;
    }
}
