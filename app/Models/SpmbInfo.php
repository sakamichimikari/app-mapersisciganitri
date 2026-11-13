<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Models\Concerns\DeletesPublicFiles;
use App\Models\Concerns\SanitizesHtml;
use Illuminate\Database\Eloquent\Model;

/** Info SPMB per tahun ajaran (docs 01 §3.4: info + tautan ke portal resmi, tanpa pendaftaran). */
class SpmbInfo extends Model
{
    use Auditable, DeletesPublicFiles, SanitizesHtml;

    protected $guarded = ['id'];

    /** Lampiran gambar di editor teks yang ikut dihapus dari server (SEC-24). */
    protected array $publicHtmlFiles = ['requirements' => 'spmb'];

    protected array $htmlFields = ['requirements'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'schedule' => 'array',
            'paths' => 'array',
            'faq' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Hanya satu tahun ajaran yang aktif.
        static::saved(function (SpmbInfo $info): void {
            if ($info->is_active) {
                static::whereKeyNot($info->getKey())->where('is_active', true)->update(['is_active' => false]);
            }
        });
    }

    public static function active(): ?self
    {
        return static::where('is_active', true)->latest('id')->first();
    }
}
