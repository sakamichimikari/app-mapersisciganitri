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

    protected array $publicFiles = ['photos'];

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
