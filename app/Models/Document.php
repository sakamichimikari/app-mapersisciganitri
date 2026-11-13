<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Models\Concerns\DeletesPublicFiles;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Dokumen unduhan publik (formulir, kalender pendidikan, dll.). Tidak boleh berisi data pribadi. */
class Document extends Model
{
    use Auditable, DeletesPublicFiles, HasSlug;

    public const CATEGORIES = [
        'umum' => 'Umum',
        'kurikulum' => 'Kurikulum dan Kalender Pendidikan',
        'spmb' => 'SPMB',
        'formulir' => 'Formulir',
        'peraturan' => 'Peraturan dan Tata Tertib',
    ];

    /** Jenis file yang boleh diunggah (tanpa HTML/SVG/skrip/makro). */
    public const MIME_TYPES = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    protected $guarded = ['id'];

    protected array $publicFiles = ['file'];

    protected array $auditExclude = ['download_count'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /** @param  Builder<Document>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public function extension(): string
    {
        return strtoupper(pathinfo($this->original_name ?: $this->file, PATHINFO_EXTENSION));
    }

    public function sizeLabel(): ?string
    {
        $disk = Storage::disk('public');

        if (! $this->file || ! $disk->exists($this->file)) {
            return null;
        }

        $kb = $disk->size($this->file) / 1024;

        return $kb >= 1024 ? str_replace('.', ',', (string) round($kb / 1024, 1)).' MB' : max(1, (int) round($kb)).' KB';
    }

    /** Nama file saat diunduh: dari judul (bukan nama asli dari komputer pengunggah). */
    public function downloadName(): string
    {
        $ext = strtolower(pathinfo($this->original_name ?: $this->file, PATHINFO_EXTENSION));

        return str($this->title)->slug().($ext ? ".{$ext}" : '');
    }
}
