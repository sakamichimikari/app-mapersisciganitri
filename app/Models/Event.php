<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Models\Concerns\DeletesPublicFiles;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\SanitizesHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Agenda sekolah. */
class Event extends Model
{
    use Auditable, DeletesPublicFiles, HasSlug, SanitizesHtml;

    protected $guarded = ['id'];

    /** File unggahan yang ikut dihapus dari server (SEC-24). */
    protected array $publicFiles = ['cover_image' => 'agenda'];

    /** Lampiran gambar di editor teks yang ikut dihapus dari server (SEC-24). */
    protected array $publicHtmlFiles = ['description' => 'agenda/lampiran'];

    protected array $htmlFields = ['description'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_all_day' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /** @param  Builder<Event>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** Agenda yang belum selesai (termasuk yang sedang berlangsung). @param  Builder<Event>  $query */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('starts_at', '>=', now()->startOfDay())
            ->orWhere('ends_at', '>=', now()))
            ->orderBy('starts_at');
    }

    /** Contoh: "Senin, 17 November 2026 · 07.30–09.00" */
    public function whenLabel(): string
    {
        $date = $this->starts_at->translatedFormat('l, j F Y');

        if ($this->ends_at && ! $this->ends_at->isSameDay($this->starts_at)) {
            $date .= ' – '.$this->ends_at->translatedFormat('l, j F Y');
        }

        if ($this->is_all_day) {
            return $date;
        }

        $time = $this->starts_at->format('H.i');

        if ($this->ends_at && $this->ends_at->isSameDay($this->starts_at)) {
            $time .= '–'.$this->ends_at->format('H.i');
        }

        return "{$date} · {$time}";
    }
}
