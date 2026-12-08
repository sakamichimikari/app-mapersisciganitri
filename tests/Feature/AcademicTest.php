<?php

namespace Tests\Feature;

use App\Auth\SudoMode;
use App\Filament\Resources\Classrooms\Pages\EditClassroom;
use App\Filament\Resources\Classrooms\RelationManagers\TeachingAssignmentsRelationManager;
use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Students\Pages\ViewStudent;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use App\Support\Roles;
use App\Support\SensitiveData;
use Database\Seeders\DemoAcademicSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Data akademik inti + pembatasan data per guru/ortu (docs 05 §2, §4; 08 C1, C5). */
class AcademicTest extends TestCase
{
    use RefreshDatabase;

    private User $homeroom;

    private User $pjokTeacher;

    private User $parent;

    private User $headmaster;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        foreach ([Roles::WALI_KELAS => 'wali.kelas', Roles::GURU_MAPEL => 'guru.mapel', Roles::ORTU => 'ortu', Roles::KEPALA_SEKOLAH => 'kepala.sekolah', Roles::SUPER_ADMIN => 'super.admin'] as $role => $local) {
            User::factory()->create(['email' => "{$local}@mapersis.test", 'password' => 'rahasia-benar'])->assignRole($role);
        }
        $this->seed(DemoAcademicSeeder::class);

        $this->homeroom = User::where('email', 'wali.kelas@mapersis.test')->first();
        $this->pjokTeacher = User::where('email', 'guru.mapel@mapersis.test')->first();
        $this->parent = User::where('email', 'ortu@mapersis.test')->first();
        $this->headmaster = User::where('email', 'kepala.sekolah@mapersis.test')->first();
        $this->superAdmin = User::where('email', 'super.admin@mapersis.test')->first();
        $this->superAdmin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        Filament::setCurrentPanel('admin');
    }

    private function studentIn(string $classroom): Student
    {
        return Classroom::where('name', $classroom)->first()->students()->first();
    }

    public function test_each_role_sees_only_its_own_students(): void
    {
        $this->assertSame(8, Student::visibleToStaff($this->homeroom)->count());
        $this->assertSame(24, Student::visibleToStaff($this->pjokTeacher)->count());
        $this->assertSame(1, Student::visibleToGuardian($this->parent)->count());
        $this->assertSame(48, Student::visibleToStaff($this->headmaster)->count());
        $this->assertSame(48, Student::visibleToStaff($this->superAdmin)->count());
    }

    public function test_teacher_gets_404_for_a_student_outside_their_class(): void
    {
        $own = $this->studentIn('4A');
        $other = $this->studentIn('1A');

        $this->actingAs($this->homeroom)->get("/admin/siswa/{$own->ulid}")->assertOk()->assertSee($own->name);
        $this->actingAs($this->homeroom)->get("/admin/siswa/{$other->ulid}")->assertNotFound();
        $this->actingAs($this->homeroom)->get('/admin/siswa')->assertOk()->assertDontSee($other->name);
    }

    public function test_teachers_cannot_create_or_edit_students(): void
    {
        $own = $this->studentIn('4A');

        $this->actingAs($this->homeroom)->get('/admin/siswa/buat')->assertForbidden();
        $this->actingAs($this->homeroom)->get("/admin/siswa/{$own->ulid}/ubah")->assertForbidden();
        $this->actingAs($this->homeroom)->get('/admin/tahun-ajaran')->assertForbidden();
    }

    public function test_student_urls_use_ulid_not_sequential_ids(): void
    {
        $student = $this->studentIn('4A');

        $this->actingAs($this->superAdmin)->get("/admin/siswa/{$student->id}")->assertNotFound();
        $this->actingAs($this->superAdmin)->get("/admin/siswa/{$student->ulid}")->assertOk();
    }

    public function test_nik_is_encrypted_indexed_and_never_shown_in_full_on_pages(): void
    {
        $student = $this->studentIn('4A');
        $nik = $student->nik;

        $this->assertStringNotContainsString($nik, (string) DB::table('students')->where('id', $student->id)->value('nik'));
        $this->assertSame($student->id, Student::whereNik($nik)->value('id'));

        foreach (["/admin/siswa/{$student->ulid}", "/admin/siswa/{$student->ulid}/ubah", '/admin/siswa'] as $url) {
            $this->actingAs($this->superAdmin)->get($url)->assertOk()->assertDontSee($nik);
        }
        $this->actingAs($this->superAdmin)->get("/admin/siswa/{$student->ulid}")->assertSee(SensitiveData::mask($nik));
    }

    public function test_nik_and_address_are_not_written_to_audit_log(): void
    {
        $student = $this->studentIn('4A');
        $student->update(['nik' => '3273999999999999', 'address' => 'Jl. Rahasia No. 1']);

        $json = json_encode(AuditLog::pluck('changes'));
        $this->assertStringNotContainsString('3273999999999999', $json);
        $this->assertStringNotContainsString('Jl. Rahasia', $json);
    }

    public function test_revealing_full_nik_needs_permission_and_identity_confirmation_and_is_logged(): void
    {
        $student = $this->studentIn('4A');

        // Wali kelas tidak punya izin melihat NIK utuh.
        $this->actingAs($this->homeroom);
        Livewire::test(ViewStudent::class, ['record' => $student->ulid])->assertActionHidden('revealNik');

        // Super Admin tanpa konfirmasi identitas: ditahan.
        $this->actingAs($this->superAdmin);
        Livewire::test(ViewStudent::class, ['record' => $student->ulid])
            ->mountAction('revealNik')
            ->assertNotified('Konfirmasi identitas dulu');
        $this->assertFalse(AuditLog::where('action', 'student.nik_viewed')->exists());

        app(SudoMode::class)->confirm($this->superAdmin);
        Livewire::test(ViewStudent::class, ['record' => $student->ulid])
            ->mountAction('revealNik')
            ->assertActionMounted('revealNik');
        $this->assertStringContainsString($student->nik, view('filament.students.reveal-nik', ['student' => $student])->render());
        $this->assertTrue(AuditLog::where('action', 'student.nik_viewed')->where('subject_id', $student->id)->exists());
    }

    public function test_creating_a_student_enrols_them_in_the_chosen_class(): void
    {
        $this->actingAs($this->superAdmin);
        $class = Classroom::where('name', '2A')->first();

        Livewire::test(CreateStudent::class)
            ->fillForm([
                'name' => 'Siswa Baru',
                'gender' => 'P',
                'status' => 'aktif',
                'nik' => '3273 0102 0304 0506',
                'classroom_id' => $class->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $student = Student::where('name', 'Siswa Baru')->first();
        $this->assertSame('3273010203040506', $student->nik);
        $this->assertTrue($student->currentClassroom()->is($class));
    }

    public function test_invalid_nik_is_rejected(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(CreateStudent::class)
            ->fillForm(['name' => 'Siswa', 'gender' => 'L', 'status' => 'aktif', 'nik' => '12345'])
            ->call('create')
            ->assertHasFormErrors(['nik']);
    }

    public function test_parent_cannot_open_the_admin_student_pages(): void
    {
        $child = Student::visibleToGuardian($this->parent)->first();

        $this->actingAs($this->parent)->get("/admin/siswa/{$child->ulid}")->assertRedirect(route('home'));
    }

    public function test_classroom_teaching_assignments_tab_renders_its_teachers(): void
    {
        $classroom = Classroom::where('name', '4A')->first();
        $assignments = $classroom->teachingAssignments()->get();
        $this->assertNotEmpty($assignments);

        Livewire::actingAs($this->superAdmin)
            ->test(TeachingAssignmentsRelationManager::class, ['ownerRecord' => $classroom, 'pageClass' => EditClassroom::class])
            ->assertOk()
            ->assertCanSeeTableRecords($assignments)
            ->assertSee($this->pjokTeacher->name);
    }
}
