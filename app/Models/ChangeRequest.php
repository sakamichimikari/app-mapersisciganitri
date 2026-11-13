<?php

namespace App\Models;

use App\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengajuan perubahan data dari orang tua. Hanya field di ALLOWED yang boleh diajukan (08 C12).
 * Payload terenkripsi dan tidak disalin ke audit log (08 C2).
 */
class ChangeRequest extends Model
{
    use Auditable;

    public const STATUSES = [
        'menunggu' => 'Menunggu verifikasi wali kelas',
        'diverifikasi' => 'Menunggu persetujuan operator',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    /** Field yang boleh diajukan orang tua: "target.field" => label. */
    public const ALLOWED = [
        'student.address' => 'Alamat siswa',
        'student.rt' => 'RT',
        'student.rw' => 'RW',
        'student.village' => 'Kelurahan',
        'student.district' => 'Kecamatan',
        'guardian.phone' => 'Nomor HP orang tua/wali',
        'guardian.occupation' => 'Pekerjaan orang tua/wali',
        'guardian.education' => 'Pendidikan terakhir orang tua/wali',
    ];

    protected $guarded = ['id'];

    protected array $auditSensitive = ['payload', 'attachment'];

    /** Tidak ikut serialisasi (toArray/JSON/Livewire), supaya nilai lama/baru terdekripsi tidak bocor (SEC-15). */
    protected $hidden = ['payload', 'attachment'];

    protected function casts(): array
    {
        return [
            'payload' => 'encrypted:array',
            'verified_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'exported_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @param  Builder<ChangeRequest>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', ['menunggu', 'diverifikasi']);
    }

    /** Pengajuan untuk siswa yang boleh dilihat user (wali kelas → kelasnya). @param  Builder<ChangeRequest>  $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('student', fn (Builder $q) => $q->visibleToStaff($user));
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['menunggu', 'diverifikasi'], true);
    }
}
