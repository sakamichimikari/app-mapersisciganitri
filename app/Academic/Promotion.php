<?php

namespace App\Academic;

use App\Audit\AuditLogger;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kenaikan kelas & kelulusan akhir tahun (docs 05 §7): salin rombel ke tahun ajaran baru,
 * naikkan siswa aktif (4A → 5A), siswa "tidak naik" tetap di tingkat yang sama, kelas 6 lulus.
 * Aman diulang: siswa yang sudah punya kelas di tahun tujuan dilewati.
 */
class Promotion
{
    /** Masa tenggang akses portal ortu setelah anak lulus/pindah (05 §5, 08 C11). */
    public const ALUMNI_GRACE_DAYS = 365;

    public const FINAL_GRADE = 6;

    /** "4A" naik ke tingkat 5 → "5A". Nama tanpa angka di depan diberi awalan tingkat baru. */
    public static function nameForGrade(Classroom $classroom, int $grade): string
    {
        $suffix = preg_replace('/^\d+/', '', $classroom->name);

        return $grade.$suffix;
    }

    /**
     * Rencana per kelas asal, untuk ditampilkan sebelum dijalankan.
     *
     * @return Collection<int, array{classroom: Classroom, target: ?string, students: Collection<int, Student>}>
     */
    public function plan(AcademicYear $from): Collection
    {
        return $from->classrooms()->orderBy('grade')->orderBy('name')->get()->map(fn (Classroom $classroom) => [
            'classroom' => $classroom,
            'target' => $classroom->grade >= self::FINAL_GRADE ? null : self::nameForGrade($classroom, $classroom->grade + 1),
            'students' => $classroom->students()->where('status', 'aktif')->get(['students.id', 'students.ulid', 'students.name', 'students.nisn']),
        ]);
    }

    /**
     * @param  list<int>  $stay  id siswa yang tidak naik kelas (tetap di tingkat yang sama)
     * @return array{promoted: int, stayed: int, graduated: int, skipped: int, classrooms: int}
     */
    public function run(AcademicYear $from, AcademicYear $to, array $stay, User $by, bool $activate = true): array
    {
        abort_if($from->is($to), 422, 'Tahun ajaran tujuan harus berbeda.');

        $stay = array_map('intval', $stay);
        $result = ['promoted' => 0, 'stayed' => 0, 'graduated' => 0, 'skipped' => 0, 'classrooms' => 0];

        DB::transaction(function () use ($from, $to, $stay, $activate, &$result): void {
            $plan = $this->plan($from);
            $alreadyPlaced = Student::whereHas('classrooms', fn ($q) => $q->where('academic_year_id', $to->id))->pluck('id')->flip();

            $target = function (string $name, int $grade) use ($to, &$result): Classroom {
                $classroom = Classroom::firstOrCreate(
                    ['academic_year_id' => $to->id, 'name' => $name],
                    ['grade' => $grade],
                );
                $result['classrooms'] += $classroom->wasRecentlyCreated ? 1 : 0;

                return $classroom;
            };

            // Salin semua rombel (termasuk kelas 1 untuk siswa baru) agar struktur tahun baru lengkap.
            foreach ($plan as $item) {
                $target($item['classroom']->name, $item['classroom']->grade);
            }

            foreach ($plan as $item) {
                /** @var Classroom $classroom */
                $classroom = $item['classroom'];

                foreach ($item['students'] as $student) {
                    if ($alreadyPlaced->has($student->id)) {
                        $result['skipped']++;

                        continue;
                    }

                    if (in_array($student->id, $stay, true)) {
                        $target($classroom->name, $classroom->grade)->students()->attach($student->id);
                        $result['stayed']++;
                    } elseif ($item['target'] === null) {
                        Student::find($student->id)->update(['status' => 'lulus']);
                        $result['graduated']++;
                    } else {
                        $target($item['target'], $classroom->grade + 1)->students()->attach($student->id);
                        $result['promoted']++;
                    }
                }
            }

            if ($activate) {
                $to->update(['is_active' => true]);
                $to->semesters()->where('number', 1)->first()?->update(['is_active' => true]);
            }
        });

        app(AuditLogger::class)->record('academic.promoted', $to, [
            'dari' => $from->name, 'ke' => $to->name, ...$result,
        ], $by);

        return $result;
    }

    /**
     * Cabut akses portal ortu untuk anak yang sudah lulus/pindah/keluar lebih dari masa tenggang,
     * lalu cabut role ortu bila tidak ada lagi anak yang bisa dilihat (akun nonaktif). Dijalankan
     * bulanan oleh scheduler.
     *
     * @return int jumlah akses yang dicabut
     */
    public function revokeAlumniAccess(): int
    {
        $students = Student::whereIn('status', ['lulus', 'pindah', 'keluar'])
            ->where('status_changed_on', '<', now()->subDays(self::ALUMNI_GRACE_DAYS)->toDateString())
            ->pluck('id');

        if ($students->isEmpty()) {
            return 0;
        }

        $links = DB::table('guardian_student')
            ->whereIn('student_id', $students)
            ->whereNull('revoked_at')
            ->get(['id', 'guardian_id', 'student_id']);

        DB::table('guardian_student')->whereIn('id', $links->pluck('id'))->update([
            'can_access_portal' => false,
            'revoked_at' => now(),
            'revoke_reason' => 'Otomatis: siswa sudah lulus/pindah lebih dari '.self::ALUMNI_GRACE_DAYS.' hari',
            'updated_at' => now(),
        ]);

        Guardian::whereIn('id', $links->pluck('guardian_id')->unique())->whereNotNull('user_id')->with('user')->get()
            ->each(function (Guardian $guardian): void {
                $stillActive = DB::table('guardian_student')
                    ->where('guardian_id', $guardian->id)
                    ->where('can_access_portal', true)
                    ->whereNull('revoked_at')
                    ->exists();

                if (! $stillActive && $guardian->user?->hasRole(Roles::ORTU)) {
                    $guardian->user->removeRole(Roles::ORTU);
                    app(AuditLogger::class)->record('guardian.account_deactivated', $guardian->user, ['alasan' => 'Semua anak sudah lulus/pindah']);
                }
            });

        if ($links->isNotEmpty()) {
            app(AuditLogger::class)->record('guardian.alumni_access_revoked', null, ['jumlah' => $links->count()]);
        }

        return $links->count();
    }
}
