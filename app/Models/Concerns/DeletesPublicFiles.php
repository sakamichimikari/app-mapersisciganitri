<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * Hapus file di disk public saat record dihapus atau filenya diganti, supaya foto (mis. foto anak)
 * tidak tertinggal online setelah kontennya dihapus atau izinnya dicabut (SEC-24).
 *
 * Model mengisi:
 * - `protected array $publicFiles = ['image' => 'berita'];`  kolom berisi satu path atau array path
 *   (cast array) => folder tempat file kolom itu disimpan;
 * - `protected array $publicHtmlFiles = ['body' => 'berita/lampiran'];`  kolom HTML editor =>
 *   folder lampirannya. Gambar yang dihapus dari isi teks ikut dihapus dari server.
 *
 * Hanya path di dalam folder yang terdaftar yang pernah dihapus, jadi path yang disisipkan ke
 * HTML atau state upload tidak bisa dipakai untuk menghapus file milik konten lain.
 */
trait DeletesPublicFiles
{
    public static function bootDeletesPublicFiles(): void
    {
        static::updated(function (self $model): void {
            foreach ($model->publicFileColumns() as $column => [$directory, $isHtml]) {
                if ($model->wasChanged($column)) {
                    $old = self::extractPaths($model->getRawOriginal($column), $isHtml);
                    $new = self::extractPaths($model->getAttributes()[$column] ?? null, $isHtml);
                    self::deleteWithin($directory, array_diff($old, $new));
                }
            }
        });

        static::deleted(function (self $model): void {
            foreach ($model->publicFileColumns() as $column => [$directory, $isHtml]) {
                self::deleteWithin($directory, self::extractPaths($model->getAttributes()[$column] ?? null, $isHtml));
            }
        });
    }

    /** @return array<string, array{0: string, 1: bool}> kolom => [folder, kolom HTML?] */
    protected function publicFileColumns(): array
    {
        $columns = [];

        foreach ($this->publicFiles ?? [] as $column => $directory) {
            $columns[$column] = [$directory, false];
        }

        foreach ($this->publicHtmlFiles ?? [] as $column => $directory) {
            $columns[$column] = [$directory, true];
        }

        return $columns;
    }

    /** @return list<string> */
    private static function extractPaths(mixed $raw, bool $isHtml): array
    {
        if ($isHtml) {
            if (! is_string($raw) || $raw === '') {
                return [];
            }

            preg_match_all('#(?:data-id="([^"]+)"|src="[^"]*/storage/([^"?\#]+))#', $raw, $matches);

            $paths = array_map('rawurldecode', array_filter([...$matches[1], ...$matches[2]]));
        } else {
            if (is_string($raw) && str_starts_with($raw, '[')) {
                $raw = json_decode($raw, true) ?: [];
            }

            $paths = (array) $raw;
        }

        return array_values(array_unique(array_filter($paths, fn ($p) => is_string($p) && $p !== '')));
    }

    /** @param  array<int, string>  $paths */
    private static function deleteWithin(string $directory, array $paths): void
    {
        $prefix = trim($directory, '/').'/';

        $safe = array_values(array_filter($paths, fn (string $path) => str_starts_with($path, $prefix)
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\')));

        if ($safe) {
            Storage::disk('public')->delete($safe);
        }
    }
}
