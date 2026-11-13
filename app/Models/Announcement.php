<?php

namespace App\Models;

use App\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Pengumuman. "Penting" → tampil sebagai pita di atas beranda. */
class Announcement extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_important' => 'boolean',
            'published_at' => 'datetime',
            'visible_until' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Announcement $announcement): void {
            $announcement->published_at ??= now();
        });
    }

    /** @param  Builder<Announcement>  $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('published_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('visible_until')->orWhere('visible_until', '>', now()))
            ->orderByDesc('published_at');
    }
}
