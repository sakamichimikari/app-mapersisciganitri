<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Support\SensitiveData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Peserta didik (docs 05 §2). NIK & No. KK terenkripsi (cast `encrypted`) + blind index NIK
 * untuk pencarian persis (08 C5). Di audit log hanya nama field sensitif yang tercatat (08 C1).
 * URL memakai ULID (bukan id berurutan).
 */
class Student extends Model
{
    use Auditable, HasUlids;

    public const STATUSES = [
        'aktif' => 'Aktif',
        'lulus' => 'Lulus',
        'pindah' => 'Pindah',
        'keluar' => 'Keluar',
    ];

    public const RELIGIONS = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

    protected $guarded = ['id', 'ulid', 'nik_bidx'];

    protected $hidden = ['nik', 'nik_bidx', 'family_card_number'];

    protected array $auditSensitive = ['nik', 'family_card_number', 'address', 'rt', 'rw'];

    protected array $auditExclude = ['nik_bidx'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'status_changed_on' => 'date',
            'photo_consent' => 'boolean',
            'nik' => 'encrypted',
            'family_card_number' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Student $student): void {
            if ($student->isDirty('nik')) {
                $student->nik = SensitiveData::normalizeNumber($student->nik);
                $student->nik_bidx = SensitiveData::blindIndex($student->nik);
            }

            if ($student->isDirty('family_card_number')) {
                $student->family_card_number = SensitiveData::normalizeNumber($student->family_card_number);
            }

            if ($student->isDirty('status')) {
                $student->status_changed_on = now();
            }
        });
    }

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    public function classrooms(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class)->withTimestamps();
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class)
            ->withPivot(['can_access_portal', 'revoked_at', 'revoked_by', 'revoke_reason'])
            ->withTimestamps();
    }

    /** Kelas pada tahun ajaran aktif. */
    public function currentClassroom(): ?Classroom
    {
        return $this->classrooms()->inActiveYear()->first();
    }

    /** @param  Builder<Student>  $query */
    public function scopeWhereNik(Builder $query, string $nik): void
    {
        $query->where('nik_bidx', SensitiveData::blindIndex($nik));
    }

    /**
     * Siswa yang boleh dilihat STAF di panel admin (docs 05 §4, SEC-18). Pemegang "ViewAll:Student"
     * melihat semua; wali kelas / guru mapel hanya siswa di kelas tahun aktif yang diwalikan / diajar.
     * Anak sendiri TIDAK ikut: staf yang juga orang tua melihat anaknya lewat panel /ortu saja
     * (di sana hanya profil, absensi, dan nilai yang sudah dirilis).
     *
     * @param  Builder<Student>  $query
     */
    public function scopeVisibleToStaff(Builder $query, User $user): void
    {
        if ($user->can('ViewAll:Student')) {
            return;
        }

        $query->whereHas('classrooms', fn (Builder $c) => $c->inActiveYear()->visibleTo($user));
    }

    /**
     * Siswa yang boleh dilihat user sebagai ORANG TUA di panel /ortu: hanya anak yang aksesnya
     * belum dicabut. Sengaja tanpa jalan pintas "ViewAll": Super Admin pun hanya melihat anaknya
     * sendiri di portal orang tua.
     *
     * @param  Builder<Student>  $query
     */
    public function scopeVisibleToGuardian(Builder $query, User $user): void
    {
        $query->whereHas('guardians', fn (Builder $g) => $g
            ->where('guardians.user_id', $user->getKey())
            ->where('guardian_student.can_access_portal', true)
            ->whereNull('guardian_student.revoked_at'));
    }

    public function maskedNik(): ?string
    {
        return SensitiveData::mask($this->nik);
    }

    public function age(): ?int
    {
        return $this->birth_date?->age;
    }
}
