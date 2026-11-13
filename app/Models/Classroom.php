<?php

namespace App\Models;

use App\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Rombongan belajar (kelas), mis. "4A" pada tahun ajaran tertentu. */
class Classroom extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'homeroom_teacher_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class)->withTimestamps()->orderBy('name');
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    /**
     * Apakah kelas ini sudah punya absensi atau penilaian? Dipakai untuk menolak penghapusan (SEC-17):
     * FK `cascadeOnDelete` menghapus semuanya langsung di database tanpa event model, jadi audit log
     * tidak mencatat baris yang hilang.
     */
    public function hasRecords(): bool
    {
        return Attendance::where('classroom_id', $this->getKey())->exists()
            || Assessment::where('classroom_id', $this->getKey())->exists();
    }

    /** @param  Builder<Classroom>  $query */
    public function scopeInActiveYear(Builder $query): void
    {
        $query->whereHas('academicYear', fn (Builder $q) => $q->where('is_active', true));
    }

    /**
     * Kelas yang boleh diakses user (docs 05 §4): lihat semua bila punya izin
     * "ViewAll:Student", selain itu kelas yang diwalikan atau diajar.
     *
     * @param  Builder<Classroom>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->can('ViewAll:Student')) {
            return;
        }

        $query->where(fn (Builder $q) => $q
            ->where('homeroom_teacher_id', $user->getKey())
            ->orWhereHas('teachingAssignments', fn (Builder $t) => $t->where('user_id', $user->getKey())));
    }

    public function getLabelAttribute(): string
    {
        return "Kelas {$this->name}";
    }
}
