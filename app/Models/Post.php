<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Models\Concerns\DeletesPublicFiles;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\SanitizesHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Berita. Tampil di website bila `is_published` dan `published_at` sudah lewat (bisa dijadwalkan). */
class Post extends Model
{
    use Auditable, DeletesPublicFiles, HasSlug, SanitizesHtml;

    protected $guarded = ['id'];

    /** File unggahan yang ikut dihapus dari server (SEC-24). */
    protected array $publicFiles = ['cover_image' => 'berita'];

    /** Lampiran gambar di editor teks yang ikut dihapus dari server (SEC-24). */
    protected array $publicHtmlFiles = ['body' => 'berita/lampiran'];

    protected array $htmlFields = ['body'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post): void {
            if ($post->is_published && ! $post->published_at) {
                $post->published_at = now();
            }

            if (blank($post->excerpt) && filled($post->body)) {
                // Beri spasi di batas paragraf/daftar sebelum tag dibuang ("admin.Berita" → "admin. Berita").
                $text = strip_tags(preg_replace('/<\/(p|li|h[1-6]|div|blockquote)>|<br\s*\/?>/i', ' ', $post->body));
                $post->excerpt = Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode($text))), 180);
            }
        });
    }

    /** @param  Builder<Post>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->where('published_at', '<=', now());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function isScheduled(): bool
    {
        return $this->is_published && $this->published_at?->isFuture();
    }
}
