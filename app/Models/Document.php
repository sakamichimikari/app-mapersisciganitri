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

    /** Ekstensi yang boleh dipakai untuk nama file unduhan. */
    public const EXTENSIONS = ['pdf', 'docx', 'xlsx', 'pptx'];

    protected $guarded = ['id'];

    /** File unggahan yang ikut dihapus dari server (SEC-24). */
    protected array $publicFiles = ['file' => 'dokumen'];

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

    /**
     * Ekstensi dari file yang DISIMPAN server (ditebak dari isi file saat unggah), bukan dari nama
     * asli kiriman pengunggah, dan hanya dari daftar putih (SEC-21: cegah formulir.hta/.bat).
     */
    public function safeExtension(): ?string
    {
        $ext = strtolower(pathinfo((string) $this->file, PATHINFO_EXTENSION));

        return in_array($ext, self::EXTENSIONS, true) ? $ext : null;
    }

    public function extension(): string
    {
        return strtoupper($this->safeExtension() ?? '');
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
        return (str($this->title)->slug()->value() ?: 'dokumen').'.'.$this->safeExtension();
    }
}
