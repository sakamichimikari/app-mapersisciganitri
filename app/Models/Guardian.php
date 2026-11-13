<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Support\SensitiveData;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Orang tua / wali siswa. Akun portal (users) opsional, dibuat lewat undangan (tahap 3e). */
class Guardian extends Model
{
    use Auditable, HasUlids;

    public const RELATIONS = [
        'ayah' => 'Ayah',
        'ibu' => 'Ibu',
        'wali' => 'Wali',
    ];

    protected $guarded = ['id', 'ulid', 'nik_bidx'];

    protected $hidden = ['nik', 'nik_bidx'];

    protected array $auditSensitive = ['nik', 'phone', 'email'];

    protected array $auditExclude = ['nik_bidx'];

    protected function casts(): array
    {
        return ['nik' => 'encrypted'];
    }

    protected static function booted(): void
    {
        static::saving(function (Guardian $guardian): void {
            if ($guardian->isDirty('nik')) {
                $guardian->nik = SensitiveData::normalizeNumber($guardian->nik);
                $guardian->nik_bidx = SensitiveData::blindIndex($guardian->nik);
            }

            if ($guardian->isDirty('email') && $guardian->email) {
                $guardian->email = mb_strtolower(trim($guardian->email));
            }
        });
    }

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class)
            ->withPivot(['can_access_portal', 'revoked_at', 'revoked_by', 'revoke_reason'])
            ->withTimestamps();
    }
}
