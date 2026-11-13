<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Models\Concerns\DeletesPublicFiles;
use App\Support\SafeUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/** Gambar besar di beranda (hero / carousel). */
class Slide extends Model
{
    use Auditable, DeletesPublicFiles;

    protected $guarded = ['id'];

    /** File unggahan yang ikut dihapus dari server (SEC-24). */
    protected array $publicFiles = ['image' => 'beranda'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Lapis kedua setelah validasi form: URL tombol berskema berbahaya tidak pernah tersimpan (SEC-02). */
    protected function ctaUrl(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => SafeUrl::sanitize($value));
    }

    /** @param  Builder<Slide>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }
}
