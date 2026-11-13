<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Models\Concerns\DeletesPublicFiles;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Album galeri foto kegiatan. Foto anak hanya diunggah bila ada izin orang tua (06 §7). */
class Album extends Model
{
    use Auditable, DeletesPublicFiles, HasSlug;

    protected $guarded = ['id'];

    /** File unggahan yang ikut dihapus dari server (SEC-24). */
    protected array $publicFiles = ['photos' => 'galeri'];

    protected function casts(): array
    {
        return [
            'taken_on' => 'date',
            'photos' => 'array',
            'is_published' => 'boolean',
        ];
    }

    /** @param  Builder<Album>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function cover(): ?string
    {
        return $this->photos[0] ?? null;
    }

    public function photoCount(): int
    {
        return count($this->photos ?? []);
    }
}
