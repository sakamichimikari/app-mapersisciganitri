<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Support\SensitiveData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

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

    // SEC-32: identitas anak lainnya juga hanya dicatat sebagai NAMA field (audit log disimpan 2 tahun dan
    // dibaca banyak admin); nama siswa sengaja tetap tampil supaya catatan bisa dipahami.
    protected array $auditSensitive = [
        'nik', 'family_card_number', 'address', 'rt', 'rw',
        'birth_date', 'birth_place', 'religion', 'nisn', 'nis', 'village', 'district', 'photo',
    ];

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

        // SEC-27: foto anak dan lampiran pengajuan (foto KK, memuat NIK seluruh keluarga) ada di disk
        // privat. FK `cascadeOnDelete` menghapus baris pengajuan langsung di database tanpa event model,
        // jadi filenya harus dihapus di sini, SEBELUM baris hilang, kalau tidak jadi file yatim permanen
        // yang ikut ke setiap backup.
        static::deleting(function (Student $student): void {
            $disk = Storage::disk('local');

            ChangeRequest::where('student_id', $student->getKey())->whereNotNull('attachment')->pluck('attachment')
                ->each(fn (string $path) => $disk->delete($path));

            if (filled($student->photo)) {
                $disk->delete($student->photo);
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
