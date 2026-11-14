<?php

namespace App\Support;

use App\Models\ChangeRequest;
use Illuminate\Support\Facades\Storage;

/**
 * Membuang file privat yang tidak dirujuk data mana pun (SEC-27). Unggahan Livewire disimpan sebelum
 * formulir dikirim; formulir yang ditinggalkan atau pengajuan yang ikut terhapus meninggalkan file
 * (foto KK memuat NIK seluruh keluarga) yang tidak pernah dihapus jadwal retensi karena tidak ada baris.
 */
class PrivateFileSweeper
{
    /** Hanya file yang lebih tua dari ini yang dibuang, supaya unggahan yang sedang diisi tidak ikut. */
    public const MIN_AGE_HOURS = 24;

    /** @return int jumlah file yang dibuang */
    public function sweepChangeRequestAttachments(): int
    {
        $disk = Storage::disk('local');
        $referenced = ChangeRequest::whereNotNull('attachment')->pluck('attachment')->flip();
        $cutoff = now()->subHours(self::MIN_AGE_HOURS)->getTimestamp();
        $removed = 0;

        foreach ($disk->files('pengajuan') as $file) {
            if ($referenced->has($file) || $disk->lastModified($file) >= $cutoff) {
                continue;
            }

            $disk->delete($file);
            $removed++;
        }

        return $removed;
    }
}
