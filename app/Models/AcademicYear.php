<?php

namespace App\Models;

use App\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tahun ajaran, mis. "2026/2027". Hanya satu yang aktif. */
class AcademicYear extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (AcademicYear $year): void {
            // Setiap tahun ajaran otomatis punya semester ganjil & genap.
            foreach ([1, 2] as $number) {
                $year->semesters()->firstOrCreate(['number' => $number]);
            }
        });

        static::saved(function (AcademicYear $year): void {
            if ($year->is_active) {
                static::whereKeyNot($year->getKey())->where('is_active', true)->update(['is_active' => false]);
            }
        });
    }

    public static function active(): ?self
    {
        return static::where('is_active', true)->first();
    }

    public function nextName(): ?string
    {
        if (! preg_match('/^(\d{4})\/(\d{4})$/D', $this->name, $matches)) {
            return null;
        }

        return sprintf('%04d/%04d', (int) $matches[1] + 1, (int) $matches[2] + 1);
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class)->orderBy('number');
    }

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class)->orderBy('grade')->orderBy('name');
    }

    /** Ada kelas di tahun ajaran ini yang sudah punya absensi/penilaian? (SEC-17, lihat Classroom::hasRecords) */
    public function hasRecords(): bool
    {
        return $this->classrooms()->get()->contains(fn (Classroom $classroom): bool => $classroom->hasRecords());
    }
}
