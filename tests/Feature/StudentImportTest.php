<?php

namespace Tests\Feature;

use App\Academic\StudentImport;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Tests\TestCase;

/** Impor Excel Dapodik / templat (docs 05 §6, 08 C14). */
class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $year = AcademicYear::create(['name' => '2026/2027', 'is_active' => true]);
        foreach (['1A', '4A'] as $name) {
            Classroom::create(['academic_year_id' => $year->id, 'grade' => (int) $name, 'name' => $name]);
        }
        $this->file = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    /** Tata letak mirip ekspor Dapodik: judul di atas, lalu baris judul kolom. */
    private function writeXlsx(array $rows, ?array $headers = null): string
    {
        $writer = new Writer;
        $writer->openToFile($this->file);
        $writer->addRow(Row::fromValues(['Daftar Peserta Didik']));
        $writer->addRow(Row::fromValues(['SDN 110 Pasirkaliki Komarabudi']));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues($headers ?? ['No', 'Nama', 'NIPD', 'JK', 'NISN', 'Tempat Lahir', 'Tanggal Lahir', 'NIK', 'Agama', 'Alamat', 'Rombel Saat Ini', 'Nama Ibu', 'HP', 'Kolom Lain']));
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        return $this->file;
    }

    private function sampleRows(): array
    {
        return [
            [1, 'ani lestari', '2026001', 'P', '0123456781', 'Bandung', '17/05/2019', '3273010101190001', 'Islam', 'Jl. Melati 1', 'Kelas 1A', 'Siti Aminah', '081211112222', 'x'],
            [2, 'Budi Santoso', '2026002', 'L', '0123456782', 'Bandung', '2018-03-02', '3273010101180002', 'Islam', 'Jl. Mawar 2', '4A', null, null, 'x'],
            [3, 'Tanpa JK', '2026003', '', '0123456783', null, null, null, null, null, '1A', null, null, 'x'],
            [4, 'NIK Salah', '2026004', 'L', '0123456784', null, null, '12345', null, null, '1A', null, null, 'x'],
            [5, 'Kelas Tak Ada', '2026005', 'L', '0123456785', null, null, null, null, null, '9Z', null, null, 'x'],
            [null, null, null, null, null, null, null, null, null, null, null, null, null, null],
        ];
    }

    public function test_preview_classifies_rows_without_saving(): void
    {
        $result = app(StudentImport::class)->preview($this->writeXlsx($this->sampleRows()));

        $this->assertSame(['new' => 2, 'update' => 0, 'unchanged' => 0, 'error' => 3], $result['summary']);
        $this->assertContains('Kolom Lain', $result['unknown_headers']);
        $this->assertSame(0, Student::count());

        $errors = collect($result['rows'])->pluck('errors')->flatten()->all();
        $this->assertContains('Jenis kelamin harus L atau P', $errors);
        $this->assertContains('NIK harus 16 digit', $errors);
        $this->assertContains('Kelas "9Z" belum ada di tahun ajaran berjalan', $errors);
    }

    public function test_import_creates_students_with_class_guardian_and_encrypted_nik(): void
    {
        $result = app(StudentImport::class)->import($this->writeXlsx($this->sampleRows()));

        $this->assertSame(['created' => 2, 'updated' => 0, 'skipped' => 3], $result);

        $ani = Student::where('nisn', '0123456781')->first();
        $this->assertSame('Ani Lestari', $ani->name);
        $this->assertSame('2019-05-17', $ani->birth_date->toDateString());
        $this->assertSame('3273010101190001', $ani->nik);
        $this->assertStringNotContainsString('3273010101190001', (string) DB::table('students')->where('id', $ani->id)->value('nik'));
        $this->assertSame('1A', $ani->currentClassroom()->name);
        $this->assertSame('Siti Aminah', $ani->guardians()->first()->name);
        $this->assertSame('081211112222', $ani->guardians()->first()->phone);

        $this->assertTrue(AuditLog::where('action', 'student.imported')->exists());
        $this->assertStringNotContainsString('3273010101190001', json_encode(AuditLog::pluck('changes')));
    }

    public function test_reimport_updates_by_nisn_without_duplicates(): void
    {
        app(StudentImport::class)->import($this->writeXlsx($this->sampleRows()));

        $rows = $this->sampleRows();
        $rows[1][9] = 'Jl. Mawar 99';       // alamat berubah
        $rows[1][10] = '1A';                // pindah kelas
        $preview = app(StudentImport::class)->preview($this->writeXlsx($rows));
        $this->assertSame(1, $preview['summary']['update']);
        $this->assertSame(1, $preview['summary']['unchanged']);

        $result = app(StudentImport::class)->import($this->file);

        $this->assertSame(2, Student::count());
        $this->assertSame(1, $result['updated']);
        $budi = Student::where('nisn', '0123456782')->first();
        $this->assertSame('Jl. Mawar 99', $budi->address);
        $this->assertSame('1A', $budi->currentClassroom()->name);
        $this->assertSame(1, $budi->classrooms()->count(), 'Kelas lama di tahun yang sama dilepas.');
        $this->assertSame(1, Student::where('nisn', '0123456781')->first()->guardians()->count(), 'Wali tidak digandakan.');
    }

    public function test_blank_cells_do_not_erase_existing_data(): void
    {
        app(StudentImport::class)->import($this->writeXlsx($this->sampleRows()));

        $rows = $this->sampleRows();
        $rows[0][9] = null; // alamat kosong di file
        app(StudentImport::class)->import($this->writeXlsx($rows));

        $this->assertSame('Jl. Melati 1', Student::where('nisn', '0123456781')->first()->address);
    }

    public function test_file_without_recognisable_headers_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);

        app(StudentImport::class)->preview($this->writeXlsx([[1, 2, 3]], ['Kolom A', 'Kolom B', 'Kolom C']));
    }

    public function test_only_permitted_users_can_open_the_import_page(): void
    {
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create();
        $admin->assignRole(Roles::SUPER_ADMIN);
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $kepsek = User::factory()->create();
        $kepsek->assignRole(Roles::KEPALA_SEKOLAH);

        $this->actingAs($admin)->get('/admin/impor-siswa')->assertOk()->assertSee('Periksa file');
        $this->actingAs($kepsek)->get('/admin/impor-siswa')->assertForbidden();
    }
}
