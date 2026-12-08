<?php

namespace Tests\Feature;

use App\Academic\Promotion;
use App\Auth\SudoMode;
use App\Filament\Pages\PromoteStudents;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\DemoAcademicSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Kenaikan kelas & kelulusan (Fase 5b, docs 05 §7). */
class PromotionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicYear $year;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        foreach ([Roles::WALI_KELAS => 'wali.kelas', Roles::GURU_MAPEL => 'guru.mapel', Roles::ORTU => 'ortu', Roles::KEPALA_SEKOLAH => 'kepala.sekolah'] as $role => $local) {
            User::factory()->create(['email' => "{$local}@mapersis.test"])->assignRole($role);
        }
        $this->seed(DemoAcademicSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Roles::SUPER_ADMIN);
        $this->admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->year = AcademicYear::active();

        Filament::setCurrentPanel('admin');
    }

    private function classIn(AcademicYear $year, string $name): ?Classroom
    {
        return Classroom::where('academic_year_id', $year->id)->where('name', $name)->first();
    }

    public function test_students_move_up_stay_back_or_graduate(): void
    {
        $class4a = $this->classIn($this->year, '4A');
        $class6a = $this->classIn($this->year, '6A');
        [$stayer, $mover] = $class4a->students->take(2)->all();
        $graduate = $class6a->students->first();

        $next = AcademicYear::create(['name' => '2027/2028']);
        $result = app(Promotion::class)->run($this->year, $next, [$stayer->id], $this->admin);

        $this->assertTrue($this->classIn($next, '5A')->students->contains($mover));
        $this->assertTrue($this->classIn($next, '4A')->students->contains($stayer));
        $this->assertSame('lulus', $graduate->fresh()->status);
        $this->assertNotNull($graduate->fresh()->status_changed_on);
        $this->assertNotNull($this->classIn($next, '1A'), 'Rombel kelas 1 disalin untuk siswa baru');
        $this->assertSame(1, $result['stayed']);
        $this->assertSame($class6a->students->count(), $result['graduated']);

        // Riwayat tahun lama tetap ada; tahun baru jadi aktif.
        $this->assertTrue($class4a->fresh()->students->contains($mover));
        $this->assertTrue($next->fresh()->is_active);
        $this->assertFalse($this->year->fresh()->is_active);
        $this->assertTrue(AuditLog::where('action', 'academic.promoted')->exists());
    }

    public function test_running_twice_does_not_duplicate(): void
    {
        $next = AcademicYear::create(['name' => '2027/2028']);
        app(Promotion::class)->run($this->year, $next, [], $this->admin, activate: false);
        $count = DB::table('classroom_student')->count();

        $again = app(Promotion::class)->run($this->year, $next, [], $this->admin, activate: false);

        $this->assertSame($count, DB::table('classroom_student')->count());
        $this->assertSame(0, $again['promoted']);
    }

    public function test_class_names_follow_the_new_grade(): void
    {
        $this->assertSame('5B', Promotion::nameForGrade(new Classroom(['name' => '4B', 'grade' => 4]), 5));
        $this->assertSame('3 Mawar', Promotion::nameForGrade(new Classroom(['name' => '2 Mawar', 'grade' => 2]), 3));
    }

    public function test_wizard_requires_identity_confirmation_and_only_operators_can_open_it(): void
    {
        $this->actingAs(User::where('email', 'kepala.sekolah@mapersis.test')->first());
        $this->assertFalse(PromoteStudents::canAccess());
        $this->actingAs(User::where('email', 'wali.kelas@mapersis.test')->first());
        $this->assertFalse(PromoteStudents::canAccess());

        $this->actingAs($this->admin);
        Livewire::test(PromoteStudents::class)
            ->assertSet('toYearName', '2027/2028')
            ->callAction('run')
            ->assertNotified('Konfirmasi identitas dulu');
        $this->assertNull(AcademicYear::where('name', '2027/2028')->first());

        $stayer = $this->classIn($this->year, '4A')->students->first();
        app(SudoMode::class)->confirm($this->admin);
        Livewire::test(PromoteStudents::class)
            ->set("stay.{$stayer->id}", true)
            ->callAction('run')
            ->assertNotified('Kenaikan kelas selesai');

        $next = AcademicYear::where('name', '2027/2028')->first();
        $this->assertTrue($this->classIn($next, '4A')->students->contains($stayer));
    }

    public function test_wizard_rejects_invalid_target_year(): void
    {
        $this->actingAs($this->admin);
        app(SudoMode::class)->confirm($this->admin);

        Livewire::test(PromoteStudents::class)
            ->set('toYearName', '2027')
            ->callAction('run')
            ->assertNotified('Nama tahun ajaran tujuan tidak valid');
        $this->assertSame(1, AcademicYear::count());
    }

    public function test_parent_access_ends_after_grace_period(): void
    {
        $parent = User::where('email', 'ortu@mapersis.test')->first();
        $child = Student::whereHas('guardians', fn ($q) => $q->where('user_id', $parent->id))->first();

        $child->update(['status' => 'lulus']);
        $this->assertSame(0, app(Promotion::class)->revokeAlumniAccess(), 'Masih dalam masa tenggang');

        Student::whereKey($child->id)->update(['status_changed_on' => now()->subDays(Promotion::ALUMNI_GRACE_DAYS + 1)->toDateString()]);
        $this->assertSame(1, app(Promotion::class)->revokeAlumniAccess());

        $this->assertNotNull(DB::table('guardian_student')->where('student_id', $child->id)->value('revoked_at'));
        $this->assertFalse($parent->fresh()->hasRole(Roles::ORTU));
        $this->assertSame(0, Student::visibleToGuardian($parent->fresh())->count());
    }
}
