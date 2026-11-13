<?php

namespace App\Models;

use App\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Semester extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(function (Semester $semester): void {
            if ($semester->is_active) {
                static::whereKeyNot($semester->getKey())->where('is_active', true)->update(['is_active' => false]);
            }
        });
    }

    /** Semester aktif; bila belum diatur, semester pertama dari tahun ajaran aktif. */
    public static function current(): ?self
    {
        return static::where('is_active', true)->first()
            ?? AcademicYear::active()?->semesters()->first();
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function getLabelAttribute(): string
    {
        return ($this->number === 1 ? 'Ganjil' : 'Genap').' '.$this->academicYear?->name;
    }
}
