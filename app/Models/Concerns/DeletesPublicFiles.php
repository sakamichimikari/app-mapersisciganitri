<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * Hapus file di disk public saat record dihapus atau filenya diganti (mis. foto anak di galeri
 * tidak tertinggal di server). Model mengisi `protected array $publicFiles = ['image'];`
 * (kolom berisi satu path, atau array path untuk kolom ber-cast array).
 */
trait DeletesPublicFiles
{
    public static function bootDeletesPublicFiles(): void
    {
        static::updated(function (self $model): void {
            foreach ($model->publicFiles as $column) {
                if ($model->wasChanged($column)) {
                    $old = self::paths($model->getRawOriginal($column));
                    $new = self::paths($model->getAttributes()[$column] ?? null);
                    self::deletePaths(array_diff($old, $new));
                }
            }
        });

        static::deleted(function (self $model): void {
            foreach ($model->publicFiles as $column) {
                self::deletePaths(self::paths($model->getAttributes()[$column] ?? null));
            }
        });
    }

    /** @return list<string> */
    private static function paths(mixed $raw): array
    {
        if (is_string($raw) && str_starts_with($raw, '[')) {
            $raw = json_decode($raw, true) ?: [];
        }

        return array_values(array_filter((array) $raw, fn ($p) => is_string($p) && $p !== ''));
    }

    /** @param  array<int, string>  $paths */
    private static function deletePaths(array $paths): void
    {
        if ($paths) {
            Storage::disk('public')->delete(array_values($paths));
        }
    }
}
