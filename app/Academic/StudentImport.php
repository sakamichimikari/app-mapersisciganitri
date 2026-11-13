<?php

namespace App\Academic;

use App\Audit\AuditLogger;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Guardian;
use App\Models\Student;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;
use Throwable;

/**
 * Impor siswa dari file Excel (.xlsx) hasil ekspor Dapodik atau templat sekolah (docs 05 §6).
 *
 * - Kolom dikenali dari judul kolom (lihat ALIASES); baris judul dicari di 15 baris pertama.
 * - Dicocokkan lewat NISN, atau NIK (blind index) bila NISN kosong.
 * - Batas (08 C14): maks MAX_ROWS baris data; ukuran & tipe file dibatasi di form unggah.
 *
 * Format ekspor Dapodik dapat berubah antar versi: bila kolom tidak dikenali, pakai templat.
 */
class StudentImport
{
    public const MAX_ROWS = 2000;

    /** Kunci internal => judul kolom yang dikenali (sudah dinormalisasi: huruf kecil, tanpa tanda baca). */
    public const ALIASES = [
        'name' => ['nama', 'nama peserta didik', 'nama siswa', 'nama lengkap'],
        'nisn' => ['nisn'],
        'nis' => ['nipd', 'nis', 'nomor induk'],
        'gender' => ['jk', 'lp', 'jenis kelamin'],
        'birth_place' => ['tempat lahir'],
        'birth_date' => ['tanggal lahir', 'tgl lahir'],
        'nik' => ['nik', 'nik siswa'],
        'family_card_number' => ['no kk', 'nomor kk', 'no kartu keluarga'],
        'religion' => ['agama'],
        'address' => ['alamat', 'alamat jalan'],
        'rt' => ['rt'],
        'rw' => ['rw'],
        'village' => ['kelurahan', 'desa kelurahan', 'kelurahan desa', 'desa'],
        'district' => ['kecamatan'],
        'classroom' => ['rombel saat ini', 'rombel', 'kelas'],
        'mother_name' => ['nama ibu', 'nama ibu kandung', 'ibu nama'],
        'father_name' => ['nama ayah', 'ayah nama'],
        'guardian_phone' => ['hp', 'no hp', 'nomor hp', 'hp orang tua'],
    ];

    public const TEMPLATE_HEADERS = ['NISN', 'NIPD', 'Nama', 'JK', 'Tempat Lahir', 'Tanggal Lahir', 'NIK', 'No KK', 'Agama', 'Alamat', 'RT', 'RW', 'Kelurahan', 'Kecamatan', 'Rombel Saat Ini', 'Nama Ibu', 'Nama Ayah', 'HP'];

    /**
     * Baca & periksa file tanpa menyimpan apa pun.
     *
     * @return array{rows: list<array>, summary: array{new: int, update: int, unchanged: int, error: int}, unknown_headers: list<string>}
     */
    public function preview(string $path): array
    {
        $rows = $this->readRows($path);
        $classrooms = $this->activeClassrooms();
        $summary = ['new' => 0, 'update' => 0, 'unchanged' => 0, 'error' => 0];

        foreach ($rows['rows'] as &$row) {
            $row['errors'] = $this->validate($row['data'], $classrooms);
            $existing = $row['errors'] ? null : $this->findExisting($row['data']);
            $row['status'] = match (true) {
                $row['errors'] !== [] => 'error',
                $existing === null => 'new',
                $this->changedFields($existing, $row['data']) === [] && ! $this->classroomChanges($existing, $row['data'], $classrooms) => 'unchanged',
                default => 'update',
            };
            $row['changes'] = $existing ? count($this->changedFields($existing, $row['data'])) : null;
            $summary[$row['status']]++;
        }

        return ['rows' => $rows['rows'], 'summary' => $summary, 'unknown_headers' => $rows['unknown_headers']];
    }

    /**
     * Simpan semua baris yang valid dalam satu transaksi.
     *
     * @return array{created: int, updated: int, skipped: int}
     */
    public function import(string $path): array
    {
        $rows = $this->readRows($path)['rows'];
        $classrooms = $this->activeClassrooms();
        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        DB::transaction(function () use ($rows, $classrooms, &$result): void {
            foreach ($rows as $row) {
                $data = $row['data'];

                if ($this->validate($data, $classrooms) !== []) {
                    $result['skipped']++;

                    continue;
                }

                $student = $this->findExisting($data) ?? new Student;
                $isNew = ! $student->exists;
                $student->fill($this->studentAttributes($data, $isNew));

                if ($isNew || $student->isDirty()) {
                    $student->save();
                    $result[$isNew ? 'created' : 'updated']++;
                }

                if (filled($data['classroom'] ?? null) && ($classroom = $classrooms->get($this->classroomKey($data['classroom'])))) {
                    $student->classrooms()->detach($classrooms->pluck('id'));
                    $student->classrooms()->attach($classroom->id);
                }

                $this->syncGuardian($student, 'ibu', $data['mother_name'] ?? null, $data['guardian_phone'] ?? null);
                $this->syncGuardian($student, 'ayah', $data['father_name'] ?? null, null);
            }
        });

        app(AuditLogger::class)->record('student.imported', null, $result);

        return $result;
    }

    /** @return array{rows: list<array>, unknown_headers: list<string>} */
    private function readRows(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);

        try {
            $columnMap = null;
            $unknown = [];
            $rows = [];

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $index => $row) {
                    $cells = array_map(fn ($cell) => $cell->getValue(), $row->getCells());

                    if ($columnMap === null) {
                        if ($index > 15) {
                            throw new RuntimeException('Judul kolom tidak ditemukan. Pastikan ada kolom "Nama" dan "NISN" atau "NIPD", atau gunakan templat.');
                        }
                        [$columnMap, $unknown] = $this->detectHeader($cells);

                        continue;
                    }

                    $data = [];
                    foreach ($columnMap as $position => $key) {
                        $data[$key] = $this->clean($cells[$position] ?? null, $key);
                    }

                    if (blank($data['name'] ?? null) && blank($data['nisn'] ?? null)) {
                        continue; // baris kosong / catatan kaki
                    }

                    if (count($rows) >= self::MAX_ROWS) {
                        throw new RuntimeException('File berisi lebih dari '.self::MAX_ROWS.' baris. Bagi menjadi beberapa file.');
                    }

                    $rows[] = ['line' => $index, 'data' => $data];
                }

                break; // hanya sheet pertama
            }

            if ($columnMap === null) {
                throw new RuntimeException('File kosong atau judul kolom tidak ditemukan.');
            }

            return ['rows' => $rows, 'unknown_headers' => $unknown];
        } finally {
            $reader->close();
        }
    }

    /** @return array{0: ?array<int, string>, 1: list<string>} */
    private function detectHeader(array $cells): array
    {
        $map = [];
        $unknown = [];

        foreach ($cells as $position => $value) {
            $normalized = $this->normalizeHeader((string) $value);

            if ($normalized === '') {
                continue;
            }

            $key = collect(self::ALIASES)->search(fn (array $aliases) => in_array($normalized, $aliases, true));

            if ($key !== false && ! in_array($key, $map, true)) {
                $map[$position] = $key;
            } elseif ($key === false) {
                $unknown[] = (string) $value;
            }
        }

        $isHeader = in_array('name', $map, true) && (in_array('nisn', $map, true) || in_array('nis', $map, true));

        return $isHeader ? [$map, $unknown] : [null, []];
    }

    private function normalizeHeader(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]/', ' ', Str::lower($value))));
    }

    private function clean(mixed $value, string $key): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $key === 'birth_date' ? Carbon::instance($value)->toDateString() : $value->format('Y-m-d');
        }

        $value = is_string($value) ? self::stripFormula(trim($value)) : $value;

        if ($value === '' || $value === null) {
            return null;
        }

        return match ($key) {
            'nisn', 'nis', 'nik', 'family_card_number', 'rt', 'rw' => preg_replace('/\D+/', '', (string) (is_float($value) ? number_format($value, 0, '', '') : $value)) ?: null,
            'gender' => match (Str::upper(Str::substr((string) $value, 0, 1))) {
                'L' => 'L',
                'P' => 'P',
                default => (string) $value,
            },
            'birth_date' => $this->parseDate((string) $value),
            'name', 'mother_name', 'father_name' => Str::of((string) $value)->squish()->title()->value(),
            default => (string) $value,
        };
    }

    /**
     * Teks berawalan karakter formula (= @, atau + - yang bukan angka/telepon) dibuang awalannya,
     * supaya tidak tersimpan lalu ikut tereksekusi saat diekspor/dibuka di Excel (SEC-22, 08 C13).
     */
    public static function stripFormula(string $value): string
    {
        while ($value !== '' && (preg_match('/^[=@\t\r]/', $value) || preg_match('/^[+\-](?![\d\s().]*$)/', $value))) {
            $value = ltrim(substr($value, 1));
        }

        return $value;
    }

    private function parseDate(string $value): ?string
    {
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $format) {
            try {
                return Carbon::createFromFormat('!'.$format, $value)->toDateString();
            } catch (Throwable) {
            }
        }

        return $value; // akan ditolak validasi
    }

    /** @return list<string> */
    private function validate(array $data, Collection $classrooms): array
    {
        $errors = [];

        if (blank($data['name'] ?? null)) {
            $errors[] = 'Nama kosong';
        }
        if (! in_array($data['gender'] ?? null, ['L', 'P'], true)) {
            $errors[] = 'Jenis kelamin harus L atau P';
        }
        if (filled($data['nisn'] ?? null) && strlen($data['nisn']) !== 10) {
            $errors[] = 'NISN harus 10 digit';
        }
        if (filled($data['nik'] ?? null) && strlen($data['nik']) !== 16) {
            $errors[] = 'NIK harus 16 digit';
        }
        if (filled($data['family_card_number'] ?? null) && strlen($data['family_card_number']) !== 16) {
            $errors[] = 'No. KK harus 16 digit';
        }
        if (filled($data['birth_date'] ?? null) && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['birth_date'])) {
            $errors[] = 'Tanggal lahir tidak terbaca';
        }
        if (filled($data['classroom'] ?? null) && ! $classrooms->has($this->classroomKey($data['classroom']))) {
            $errors[] = "Kelas \"{$data['classroom']}\" belum ada di tahun ajaran berjalan";
        }
        if (blank($data['nisn'] ?? null) && blank($data['nik'] ?? null)) {
            $errors[] = 'Perlu NISN atau NIK untuk mencocokkan data';
        }

        return $errors;
    }

    private function findExisting(array $data): ?Student
    {
        if (filled($data['nisn'] ?? null) && ($student = Student::where('nisn', $data['nisn'])->first())) {
            return $student;
        }

        return filled($data['nik'] ?? null) ? Student::whereNik($data['nik'])->first() : null;
    }

    private function studentAttributes(array $data, bool $isNew): array
    {
        $fields = ['name', 'nisn', 'nis', 'gender', 'birth_place', 'birth_date', 'nik', 'family_card_number', 'religion', 'address', 'rt', 'rw', 'village', 'district'];

        // Data kosong di file tidak menghapus data yang sudah ada.
        return collect($fields)
            ->filter(fn (string $field) => filled($data[$field] ?? null))
            ->mapWithKeys(fn (string $field) => [$field => $data[$field]])
            ->when($isNew, fn ($c) => $c->put('status', 'aktif'))
            ->all();
    }

    /** @return list<string> */
    private function changedFields(Student $student, array $data): array
    {
        $probe = (clone $student)->fill($this->studentAttributes($data, false));

        return array_keys($probe->getDirty());
    }

    private function classroomChanges(Student $student, array $data, Collection $classrooms): bool
    {
        $target = filled($data['classroom'] ?? null) ? $classrooms->get($this->classroomKey($data['classroom'])) : null;

        return $target && ! $student->classrooms()->whereKey($target->id)->exists();
    }

    /** @return Collection<string, Classroom> */
    private function activeClassrooms(): Collection
    {
        $year = AcademicYear::active();

        return $year
            ? Classroom::where('academic_year_id', $year->id)->get()->keyBy(fn (Classroom $c) => $this->classroomKey($c->name))
            : collect();
    }

    /** "Kelas 4 A", "4A", "4-a" → "4a". */
    private function classroomKey(string $name): string
    {
        return Str::lower(preg_replace('/[^a-z0-9]/i', '', preg_replace('/^kelas/i', '', trim($name))));
    }

    private function syncGuardian(Student $student, string $relation, ?string $name, ?string $phone): void
    {
        if (blank($name)) {
            return;
        }

        $guardian = $student->guardians()->where('relation', $relation)->first();

        if ($guardian) {
            if ($phone && blank($guardian->phone)) {
                $guardian->update(['phone' => $phone]);
            }

            return;
        }

        $student->guardians()->attach(Guardian::create(['name' => $name, 'relation' => $relation, 'phone' => $phone]));
    }
}
