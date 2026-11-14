<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Catatan audit. Append-only: model menolak diubah/dihapus. Pemangkasan > 2 tahun
 * (keputusan #13) memakai MassPrunable (query langsung, lewat scheduler).
 */
class AuditLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    public const RETENTION_YEARS = 2;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit log tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Audit log tidak boleh dihapus.'));
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return Builder<AuditLog> */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subYears(self::RETENTION_YEARS));
    }

    /** Label aksi yang mudah dipahami operator. */
    public static function actionLabels(): array
    {
        return [
            'created' => 'Membuat data',
            'updated' => 'Mengubah data',
            'deleted' => 'Menghapus data',
            'auth.login' => 'Masuk',
            'auth.logout' => 'Keluar',
            'auth.login_failed' => 'Gagal masuk',
            'auth.locked' => 'Akun dikunci sementara',
            'auth.sudo_confirmed' => 'Konfirmasi identitas',
            'role.attached' => 'Diberi role',
            'role.detached' => 'Role dicabut',
            'permission.attached' => 'Izin ditambahkan',
            'permission.detached' => 'Izin dicabut',
            'device.trusted' => 'Perangkat diingat',
            'device.revoked' => 'Perangkat dilupakan',
            'student.nik_viewed' => 'Melihat NIK/KK siswa',
            'guardian.portal_revoked' => 'Akses portal wali dicabut',
            'student.imported' => 'Impor data siswa',
            'guardian.activated' => 'Akun portal orang tua diaktifkan',
            'change_request.approved' => 'Pengajuan perubahan data disetujui',
            'change_request.exported' => 'Ekspor perubahan untuk Dapodik',
            'security.login_otp_enabled' => 'OTP login dinyalakan',
            'security.login_otp_disabled' => 'OTP login dimatikan',
        ];
    }

    public function getActionLabelAttribute(): string
    {
        return static::actionLabels()[$this->action] ?? $this->action;
    }
}
