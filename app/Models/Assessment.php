<?php

namespace App\Models;

use App\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu penilaian (mis. "Sumatif Bab 2") untuk satu kelas & mapel di satu semester. */
class Assessment extends Model
{
    use Auditable;

    public const TYPES = [
        'formatif' => 'Formatif',
        'sumatif' => 'Sumatif lingkup materi',
        'sas' => 'Sumatif akhir semester',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'released_at' => 'datetime',
        ];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class);
    }

    /** @param  Builder<Assessment>  $query */
    public function scopeReleased(Builder $query): void
    {
        $query->whereNotNull('released_at');
    }

    public function isReleased(): bool
    {
        return $this->released_at !== null;
    }

    /**
     * Boleh $user mengisi nilai mapel ini di kelas ini? Wali kelas: semua mapel di kelasnya.
     * Guru mapel: mapel yang ditugaskan. Admin (ManageAll:Assessment): semua.
     */
    public static function canManage(User $user, Classroom $classroom, Subject $subject): bool
    {
        if ($user->can('ManageAll:Assessment')) {
            return true;
        }

        if (! $user->can('Manage:Assessment')) {
            return false;
        }

        return $classroom->homeroom_teacher_id === $user->getKey()
            || $classroom->teachingAssignments()->where('user_id', $user->getKey())->where('subject_id', $subject->getKey())->exists();
    }
}
