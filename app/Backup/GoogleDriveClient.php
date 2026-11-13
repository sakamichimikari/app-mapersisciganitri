<?php

namespace App\Backup;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien Google Drive minimal untuk backup off-site (docs 06 §4, SEC-08). Sengaja tanpa
 * google/apiclient (puluhan ribu file, berat untuk shared hosting): cukup REST + HTTP client.
 *
 * Memakai OAuth "Desktop app" milik akun Google SEKOLAH dengan scope `drive.file`: aplikasi
 * hanya bisa melihat/mengubah file yang ia buat sendiri, bukan isi Drive sekolah lainnya.
 */
class GoogleDriveClient
{
    public const SCOPE = 'https://www.googleapis.com/auth/drive.file';

    public const REDIRECT_URI = 'http://127.0.0.1';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const API = 'https://www.googleapis.com/drive/v3';

    private const UPLOAD = 'https://www.googleapis.com/upload/drive/v3/files';

    /** Ukuran potongan unggahan: kelipatan 256 KB, kecil agar hemat memori di shared hosting. */
    public const CHUNK_BYTES = 8 * 1024 * 1024;

    public function __construct(
        private readonly ?string $clientId = null,
        private readonly ?string $clientSecret = null,
        private readonly ?string $refreshToken = null,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            config('services.google_drive.client_id'),
            config('services.google_drive.client_secret'),
            config('services.google_drive.refresh_token'),
        );
    }

    public function isConfigured(): bool
    {
        return filled($this->clientId) && filled($this->clientSecret) && filled($this->refreshToken);
    }

    public function authorizationUrl(): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => self::REDIRECT_URI,
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
        ]);
    }

    /** Tukar kode dari halaman persetujuan Google dengan refresh token (sekali saja, saat pemasangan). */
    public function exchangeCode(string $code): string
    {
        $response = Http::asForm()->timeout(30)->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => self::REDIRECT_URI,
            'grant_type' => 'authorization_code',
        ]);

        $token = $response->json('refresh_token');

        if ($response->failed() || blank($token)) {
            throw new RuntimeException('Google menolak kode: '.($response->json('error_description') ?? $response->json('error') ?? $response->status()));
        }

        return $token;
    }

    public function createFolder(string $name): string
    {
        $response = $this->api()->post(self::API.'/files?fields=id', [
            'name' => $name,
            'mimeType' => 'application/vnd.google-apps.folder',
        ])->throw();

        return $response->json('id');
    }

    /** @return list<array{id: string, name: string, createdTime: string, size: ?string}> */
    public function listFiles(string $folderId): array
    {
        $files = [];
        $pageToken = null;

        do {
            $response = $this->api()->get(self::API.'/files', array_filter([
                'q' => sprintf("'%s' in parents and trashed = false", addslashes($folderId)),
                'fields' => 'nextPageToken, files(id, name, createdTime, size)',
                'orderBy' => 'createdTime desc',
                'pageSize' => 100,
                'pageToken' => $pageToken,
            ]))->throw();

            $files = [...$files, ...$response->json('files', [])];
            $pageToken = $response->json('nextPageToken');
        } while ($pageToken);

        return $files;
    }

    /** Unggah bertahap (resumable) supaya file besar tidak dimuat utuh ke memori. Mengembalikan id file. */
    public function upload(string $localPath, string $name, string $folderId): string
    {
        $size = filesize($localPath);

        if ($size === false) {
            throw new RuntimeException("File tidak bisa dibaca: {$localPath}");
        }

        $session = $this->api()
            ->withHeaders(['X-Upload-Content-Type' => 'application/zip', 'X-Upload-Content-Length' => (string) $size])
            ->post(self::UPLOAD.'?uploadType=resumable&fields=id', ['name' => $name, 'parents' => [$folderId]])
            ->throw()
            ->header('Location');

        if (blank($session)) {
            throw new RuntimeException('Google tidak memberi alamat unggahan.');
        }

        $handle = fopen($localPath, 'rb');
        $offset = 0;

        try {
            do {
                $chunk = $size === 0 ? '' : fread($handle, self::CHUNK_BYTES);
                $length = strlen($chunk);
                $range = $size === 0 ? 'bytes */0' : sprintf('bytes %d-%d/%d', $offset, $offset + $length - 1, $size);

                $response = Http::withToken($this->accessToken())
                    ->withoutRedirecting() // 308 = "potongan diterima", bukan redirect
                    ->timeout(300)
                    ->withHeaders(['Content-Range' => $range])
                    ->withBody($chunk, 'application/zip')
                    ->put($session);

                $offset += $length;

                if ($response->status() === 308) {
                    continue; // potongan diterima, lanjut
                }

                $response->throw();

                return $response->json('id');
            } while ($offset < $size);
        } finally {
            fclose($handle);
        }

        throw new RuntimeException('Unggahan berhenti sebelum selesai.');
    }

    public function delete(string $fileId): void
    {
        $this->api()->delete(self::API.'/files/'.rawurlencode($fileId))->throw();
    }

    private function api(): PendingRequest
    {
        return Http::withToken($this->accessToken())->acceptJson()->timeout(60)->retry(2, 1000, throw: false);
    }

    private function accessToken(): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Google Drive belum diatur (GOOGLE_DRIVE_CLIENT_ID/SECRET/REFRESH_TOKEN).');
        }

        // Token akses berlaku ±1 jam; simpan sebentar saja.
        return Cache::remember('backup:gdrive-token:'.sha1($this->refreshToken), now()->addMinutes(45), function (): string {
            $response = Http::asForm()->timeout(30)->post(self::TOKEN_URL, [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $this->refreshToken,
                'grant_type' => 'refresh_token',
            ]);

            if ($response->failed() || blank($response->json('access_token'))) {
                // Jangan cetak token/secret ke log; cukup kode galatnya.
                throw new RuntimeException('Gagal mendapat akses Google Drive: '.($response->json('error') ?? $response->status()).'. Sambungkan ulang dengan php artisan backup:google-auth.');
            }

            return $response->json('access_token');
        });
    }
}
