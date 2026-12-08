<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Guardian;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;

/**
 * Data akademik CONTOH untuk development lokal: nama siswa & NIK FIKTIF (bukan data asli,
 * docs 08 §4.1). Hanya dijalankan di local/testing (lihat DatabaseSeeder).
 *
 * - Tahun ajaran 2026/2027 (semester ganjil aktif), mapel SD, kelas 1A–6A.
 * - wali.kelas@mapersis.test = wali kelas 4A; guru.mapel@mapersis.test = guru PJOK kelas 4A–6A.
 * - ortu@mapersis.test = wali dari satu siswa kelas 4A.
 */
class DemoAcademicSeeder extends Seeder
{
    public function run(): void
    {
        // SEC-39: seeder ini bisa dipanggil langsung (`db:seed --class=...`), tidak hanya lewat DatabaseSeeder.
        abort_unless(app()->environment(['local', 'testing']), 403, 'Seeder demo hanya untuk local/testing.');

        if (AcademicYear::where('name', '2026/2027')->exists()) {
            return;
        }

        $faker = Faker::create('id_ID');
        $faker->seed(110);

        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-13', 'ends_on' => '2027-06-26', 'is_active' => true]);
        Semester::where('academic_year_id', $year->id)->where('number', 1)->first()->update(['is_active' => true]);

        $subjects = collect([
            ['Pendidikan Agama Islam dan Budi Pekerti', 'PAI'],
            ['Pendidikan Pancasila', 'PP'],
            ['Bahasa Indonesia', 'B. Indo'],
            ['Matematika', 'MTK'],
            ['Ilmu Pengetahuan Alam dan Sosial', 'IPAS'],
            ['Pendidikan Jasmani, Olahraga, dan Kesehatan', 'PJOK'],
            ['Seni Budaya', 'SBdP'],
            ['Bahasa Inggris', 'B. Ing'],
            ['Bahasa Sunda', 'B. Sunda'],
        ])->map(fn ($s, $i) => Subject::create(['name' => $s[0], 'short_name' => $s[1], 'sort' => $i]));

        $homeroom = User::where('email', 'wali.kelas@mapersis.test')->first();
        $pjokTeacher = User::where('email', 'guru.mapel@mapersis.test')->first();
        $parentUser = User::where('email', 'ortu@mapersis.test')->first();
        $pjok = $subjects->firstWhere('short_name', 'PJOK');

        foreach (range(1, 6) as $grade) {
            $classroom = Classroom::create([
                'academic_year_id' => $year->id,
                'grade' => $grade,
                'name' => "{$grade}A",
                'homeroom_teacher_id' => $grade === 4 ? $homeroom?->id : null,
            ]);

            if ($grade >= 4 && $pjokTeacher) {
                $classroom->teachingAssignments()->create(['user_id' => $pjokTeacher->id, 'subject_id' => $pjok->id]);
            }

            foreach (range(1, 8) as $i) {
                $gender = $faker->randomElement(['L', 'P']);
                $student = Student::create([
                    'name' => $faker->firstName($gender === 'L' ? 'male' : 'female').' '.$faker->lastName(),
                    'nisn' => (string) $faker->unique()->numerify('31########'),
                    'nis' => (string) $faker->unique()->numerify('2026###'),
                    'gender' => $gender,
                    'birth_place' => 'Bandung',
                    'birth_date' => now()->subYears(6 + $grade)->subDays($faker->numberBetween(0, 360)),
                    'religion' => 'Islam',
                    'nik' => '3273'.$faker->numerify('############'),
                    'family_card_number' => '3273'.$faker->numerify('############'),
                    'address' => 'Jl. Contoh No. '.$faker->numberBetween(1, 99),
                    'rt' => sprintf('%02d', $faker->numberBetween(1, 9)),
                    'rw' => sprintf('%02d', $faker->numberBetween(1, 9)),
                    'village' => 'Sukaraja',
                    'district' => 'Cicendo',
                ]);
                $classroom->students()->attach($student);

                $mother = Guardian::create([
                    'name' => $faker->firstName('female').' '.$faker->lastName(),
                    'relation' => 'ibu',
                    'nik' => '3273'.$faker->numerify('############'),
                    'phone' => '08'.$faker->numerify('##########'),
                    'occupation' => $faker->randomElement(['Ibu rumah tangga', 'Karyawan swasta', 'Wiraswasta', 'Guru']),
                ]);
                $student->guardians()->attach($mother);

                // Orang tua demo = wali siswa pertama kelas 4A.
                if ($grade === 4 && $i === 1 && $parentUser) {
                    $mother->update(['user_id' => $parentUser->id, 'email' => $parentUser->email, 'name' => $parentUser->name]);
                }
            }
        }
    }
}
