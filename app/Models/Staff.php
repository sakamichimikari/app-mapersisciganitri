<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Models\Concerns\DeletesPublicFiles;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Profil publik guru & tendik (docs 01 §3.1, 06 §4): hanya nama, jabatan, mapel, foto.
 * Tanpa NIP/NUPTK/HP pribadi. Foto tampil hanya bila `photo_consent`.
 */
class Staff extends Model
{
    use Auditable, DeletesPublicFiles, HasSlug;

    public const GROUPS = [
        'pimpinan' => 'Pimpinan',
        'guru' => 'Guru',
        'tendik' => 'Tenaga kependidikan',
    ];

    protected $table = 'staff';

    protected string $slugSource = 'name';

    protected $guarded = ['id'];

    /** File unggahan yang ikut dihapus dari server (SEC-24). */
    protected array $publicFiles = ['photo' => 'guru'];

    protected function casts(): array
    {
        return [
            'photo_consent' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    /** @param  Builder<Staff>  $query */
    public function scopePublic(Builder $query): void
    {
        $query->where('is_public', true)->orderBy('sort')->orderBy('name');
    }

    public function publicPhoto(): ?string
    {
        return $this->photo_consent ? $this->photo : null;
    }

    /** Inisial untuk avatar tanpa foto, gelar seperti "Drs." / "S.Pd." diabaikan. */
    public function initials(): string
    {
        $words = collect(preg_split('/\s+/', trim(preg_replace('/[^\pL\s.,]/u', '', (string) $this->name))))
            ->reject(fn (string $word): bool => $word === '' || str_contains($word, '.') || str_contains($word, ','));

        return mb_strtoupper($words->take(2)->map(fn (string $word): string => mb_substr($word, 0, 1))->implode(''));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
