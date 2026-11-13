<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Models\Concerns\DeletesPublicFiles;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\SanitizesHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Kegiatan ekstrakurikuler. */
class Extracurricular extends Model
{
    use Auditable, DeletesPublicFiles, HasSlug, SanitizesHtml;

    protected $guarded = ['id'];

    /** File unggahan yang ikut dihapus dari server (SEC-24). */
    protected array $publicFiles = ['image' => 'ekskul'];

    /** Lampiran gambar di editor teks yang ikut dihapus dari server (SEC-24). */
    protected array $publicHtmlFiles = ['description' => 'ekskul/lampiran'];

    protected string $slugSource = 'name';

    protected array $htmlFields = ['description'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /** @param  Builder<Extracurricular>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort')->orderBy('name');
    }
}
