<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Models\Concerns\DeletesPublicFiles;
use App\Models\Concerns\SanitizesHtml;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Profil sekolah (satu baris). Dibaca website lewat `SchoolProfile::current()` (di-cache). */
class SchoolProfile extends Model
{
    use Auditable, DeletesPublicFiles, SanitizesHtml;

    public const CACHE_KEY = 'school_profile';

    protected $guarded = ['id'];

    /** File unggahan yang ikut dihapus dari server (SEC-24). */
    protected array $publicFiles = ['logo' => 'sekolah', 'headmaster_photo' => 'sekolah'];

    /** Lampiran gambar di editor teks yang ikut dihapus dari server (SEC-24). */
    protected array $publicHtmlFiles = ['mission' => 'sekolah', 'history' => 'sekolah'];

    protected array $htmlFields = ['mission', 'history'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function current(): self
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->first()
            ?? new static(['name' => config('app.name')]));
    }

    public function fullAddress(): string
    {
        return collect([
            $this->address,
            $this->village ? "Kel. {$this->village}" : null,
            $this->district ? "Kec. {$this->district}" : null,
            trim("{$this->city} {$this->postal_code}") ?: null,
            $this->province,
        ])->filter()->implode(', ');
    }

    public function mapUrl(): ?string
    {
        return $this->latitude && $this->longitude
            ? "https://www.openstreetmap.org/?mlat={$this->latitude}&mlon={$this->longitude}#map=17/{$this->latitude}/{$this->longitude}"
            : null;
    }

    public function whatsappUrl(): ?string
    {
        $number = preg_replace('/\D+/', '', (string) $this->whatsapp);

        if ($number === '') {
            return null;
        }

        return 'https://wa.me/'.(str_starts_with($number, '0') ? '62'.substr($number, 1) : $number);
    }
}
