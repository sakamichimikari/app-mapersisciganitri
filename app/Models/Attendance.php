<?php

namespace App\Models;

use App\Audit\Auditable;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Absensi harian siswa. Koreksi oleh guru dibatasi H+3 (keputusan #9). */
class Attendance extends Model
{
    use Auditable;

    public const STATUSES = [
        'H' => 'Hadir',
        'S' => 'Sakit',
        'I' => 'Izin',
        'A' => 'Alpa',
    ];

    /** Guru boleh mengisi/mengoreksi sampai sekian hari ke belakang. */
    public const TEACHER_EDIT_DAYS = 3;

    protected $guarded = ['id'];

    /**
     * Simpan selalu sebagai "Y-m-d". Cast `date` bawaan menyimpan "Y-m-d 00:00:00", yang di SQLite
     * tidak cocok dengan pencarian `where('date', '2026-11-14')` (absensi bisa terbaca kosong/ganda).
     */
    protected function date(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? Carbon::parse($value)->startOfDay() : null,
            set: fn (mixed $value) => $value ? Carbon::parse($value)->toDateString() : null,
        );
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /** Boleh $user mengisi absensi kelas ini pada tanggal ini? */
    public static function canRecord(User $user, Classroom $classroom, CarbonInterface $date): bool
    {
        if ($date->isAfter(today())) {
            return false;
        }

        if ($user->can('ManageAll:Attendance')) {
            return true;
        }

        return $user->can('Record:Attendance')
            && $classroom->homeroom_teacher_id === $user->getKey()
            && $date->greaterThanOrEqualTo(today()->subDays(self::TEACHER_EDIT_DAYS));
    }
}
