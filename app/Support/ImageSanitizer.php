<?php

namespace App\Support;

use GdImage;
use RuntimeException;

/**
 * Menggambar ulang gambar unggahan di server (SEC-23, docs 06 §5): metadata EXIF/GPS (lokasi rumah/sekolah,
 * waktu, perangkat), komentar/ICC, dan data tersisip di akhir file (polyglot) hilang karena hanya piksel
 * yang disalin ke gambar baru. Pengecilan di browser (FilePond) bisa dilewati lewat unggahan Livewire
 * langsung, jadi tidak boleh jadi satu-satunya pertahanan.
 *
 * Hemat memori untuk shared hosting: satu gambar diproses lalu dilepas sebelum yang berikutnya, dan
 * gambar di atas MAX_PIXELS ditolak SEBELUM didekode (kotak piksel raksasa menghabiskan RAM).
 */
final class ImageSanitizer
{
    /** ±16 megapiksel ≈ 64 MB saat didekode; foto HP 12 MP lolos, 48 MP mentah ditolak. */
    public const MAX_PIXELS = 16_000_000;

    private const SUPPORTED = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return string isi gambar baru (format sama dengan input), tanpa metadata
     *
     * @throws RuntimeException bila bukan gambar yang didukung, rusak, atau terlalu besar
     */
    public static function clean(string $bytes, string $mime, int $maxWidth = 1600): string
    {
        if (! in_array($mime, self::SUPPORTED, true)) {
            throw new RuntimeException('Format gambar tidak didukung. Gunakan JPG, PNG, atau WebP.');
        }

        $info = @getimagesizefromstring($bytes);

        if ($info === false || ($info['mime'] ?? null) !== $mime) {
            throw new RuntimeException('File bukan gambar yang valid.');
        }

        [$width, $height] = $info;

        if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
            throw new RuntimeException('Foto terlalu besar untuk diproses. Kecilkan dulu (maksimal sekitar 16 megapiksel).');
        }

        $source = @imagecreatefromstring($bytes);

        if (! $source instanceof GdImage) {
            throw new RuntimeException('File gambar rusak atau tidak bisa dibaca.');
        }

        try {
            if ($mime === 'image/jpeg') {
                $source = self::applyExifOrientation($source, $bytes);
            }

            $source = self::downscale($source, $maxWidth);

            return self::encode($source, $mime);
        } finally {
            imagedestroy($source);
        }
    }

    private static function downscale(GdImage $image, int $maxWidth): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width <= $maxWidth) {
            return $image;
        }

        $newHeight = max(1, (int) round($height * $maxWidth / $width));
        $resized = imagecreatetruecolor($maxWidth, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $maxWidth, $newHeight, $width, $height);
        imagedestroy($image);

        return $resized;
    }

    /** Foto HP sering disimpan miring dengan tanda orientasi EXIF; tanpa ini hasilnya berputar saat EXIF dibuang. */
    private static function applyExifOrientation(GdImage $image, string $bytes): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        if ($rotated instanceof GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    private static function encode(GdImage $image, string $mime): string
    {
        ob_start();

        match ($mime) {
            'image/jpeg' => imagejpeg($image, null, 85),
            'image/png' => self::encodePng($image),
            'image/webp' => imagewebp($image, null, 82),
        };

        $output = (string) ob_get_clean();

        if ($output === '') {
            throw new RuntimeException('Gagal memproses gambar.');
        }

        return $output;
    }

    private static function encodePng(GdImage $image): void
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagepng($image, null, 6);
    }
}
