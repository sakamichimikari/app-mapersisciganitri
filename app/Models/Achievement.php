<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Models\Concerns\DeletesPublicFiles;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Prestasi siswa/sekolah. */
class Achievement extends Model
{
    use Auditable, DeletesPublicFiles, HasSlug;

    public const LEVELS = [
        'sekolah' => 'Tingkat Madrasah',
        'kecamatan' => 'Tingkat Kecamatan',
        'kota' => 'Tingkat Kota/Kabupaten',
        'provinsi' => 'Tingkat Provinsi',
        'nasional' => 'Tingkat Nasional',
        'internasional' => 'Tingkat Internasional',
    ];

    protected $guarded = ['id'];

    /** File unggahan yang ikut dihapus dari server (SEC-24). */
    protected array $publicFiles = ['image' => 'prestasi'];

    protected function casts(): array
    {
        return [
            'achieved_on' => 'date',
            'is_published' => 'boolean',
        ];
    }

    /** @param  Builder<Achievement>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level] ?? ucfirst((string) $this->level);
    }
}
