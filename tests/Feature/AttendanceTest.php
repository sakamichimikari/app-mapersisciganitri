<?php

namespace Tests\Feature;

use App\Filament\Pages\AttendanceRecap;
use App\Filament\Pages\RecordAttendance;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\DemoAcademicSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Absensi harian & rekap (docs 03 §2, keputusan #9: koreksi guru maks H+3). */
class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $homeroom;

    private User $admin;

    private Classroom $class4a;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        foreach ([Roles::WALI_KELAS => 'wali.kelas', Roles::GURU_MAPEL => 'guru.mapel', Roles::ORTU => 'ortu', Roles::KEPALA_SEKOLAH => 'kepala.sekolah'] as $role => $local) {
            User::factory()->create(['email' => "{$local}@mapersis.test"])->assignRole($role);
        }
        $this->seed(DemoAcademicSeeder::class);

        $this->homeroom = User::where('email', 'wali.kelas@mapersis.test')->first();
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Roles::SUPER_ADMIN);
        $this->admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->class4a = Classroom::where('name', '4A')->first();

        Filament::setCurrentPanel('admin');
    }

    public function test_homeroom_teacher_records_attendance_with_everyone_present_by_default(): void
    {
        $students = $this->class4a->students;
        $sick = $students->first();

        $this->actingAs($this->homeroom);
        Livewire::test(RecordAttendance::class)
            ->assertSet('classroomId', $this->class4a->id)
            ->assertSee($sick->name)
            ->call('setStatus', $sick->id, 'S')
            ->set("notes.{$sick->id}", 'Demam, surat dokter menyusul')
            ->call('save')
            ->assertNotified('Absensi tersimpan');

        $this->assertSame(8, Attendance::where('date', today()->toDateString())->count());
        $this->assertSame(7, Attendance::where('date', today()->toDateString())->where('status', 'H')->count());
        $record = Attendance::where('student_id', $sick->id)->first();
        $this->assertSame('S', $record->status);
        $this->assertSame('Demam, surat dokter menyusul', $record->note);
        $this->assertSame($this->homeroom->id, $record->recorded_by);
    }

    public function test_saving_again_updates_instead_of_duplicating(): void
    {
        $student = $this->class4a->students->first();
        $this->actingAs($this->homeroom);

        Livewire::test(RecordAttendance::class)->call('save');
        Livewire::test(RecordAttendance::class)
            ->assertSet('alreadySaved', true)
            ->call('setStatus', $student->id, 'A')
            ->call('save');

        $this->assertSame(8, Attendance::count());
        $this->assertSame('A', Attendance::where('student_id', $student->id)->value('status'));
    }

    public function test_teacher_only_sees_own_class_and_cannot_tamper_with_other_classes(): void
    {
        $other = Classroom::where('name', '1A')->first();
        $outsider = $other->students->first();

        $this->actingAs($this->homeroom);
        $page = Livewire::test(RecordAttendance::class);
        $this->assertSame([$this->class4a->id], $page->instance()->classroomOptions()->keys()->all());

        $page->set('classroomId', $other->id)->call('save')->assertNotified('Absensi tanggal ini tidak bisa diubah');
        $this->assertSame(0, Attendance::where('classroom_id', $other->id)->count());

        // ID siswa kelas lain diselipkan lewat state → diabaikan.
        Livewire::test(RecordAttendance::class)
            ->call('setStatus', $outsider->id, 'A')
            ->set("statuses.{$outsider->id}", 'A')
            ->call('save');
        $this->assertFalse(Attendance::where('student_id', $outsider->id)->exists());
    }

    public function test_teacher_can_correct_up_to_three_days_back_but_not_older_or_future(): void
    {
        $this->actingAs($this->homeroom);

        Livewire::test(RecordAttendance::class)->set('date', today()->subDays(3)->toDateString())->call('save')->assertNotified('Absensi tersimpan');
        Livewire::test(RecordAttendance::class)->set('date', today()->subDays(4)->toDateString())->call('save')->assertNotified('Absensi tanggal ini tidak bisa diubah');
        Livewire::test(RecordAttendance::class)->set('date', today()->addDay()->toDateString())->call('save')->assertNotified('Absensi tanggal ini tidak bisa diubah');

        $this->assertSame([today()->subDays(3)->toDateString()], Attendance::distinct()->pluck('date')->map->toDateString()->all());
    }

    public function test_admin_can_correct_old_attendance_of_any_class(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(RecordAttendance::class)
            ->set('classroomId', Classroom::where('name', '1A')->value('id'))
            ->set('date', today()->subDays(20)->toDateString())
            ->call('save')
            ->assertNotified('Absensi tersimpan');

        $this->assertSame(8, Attendance::count());
    }

    public function test_subject_teachers_and_parents_cannot_record_attendance(): void
    {
        $this->actingAs(User::where('email', 'guru.mapel@mapersis.test')->first())->get('/admin/absensi')->assertForbidden();
        $this->actingAs(User::where('email', 'ortu@mapersis.test')->first())->get('/admin/absensi')->assertRedirect(route('home'));
        $this->actingAs($this->homeroom)->get('/admin/absensi')->assertOk()->assertSee('Simpan absensi');
    }

    public function test_monthly_recap_counts_statuses_and_rate(): void
    {
        $student = $this->class4a->students->first();
        foreach ([['H', 3], ['S', 1]] as [$status, $days]) {
            foreach (range(1, $days) as $i) {
                Attendance::create(['student_id' => $student->id, 'classroom_id' => $this->class4a->id, 'date' => today()->startOfMonth()->addDays($status === 'H' ? $i : 10), 'status' => $status]);
            }
        }

        $this->actingAs(User::where('email', 'kepala.sekolah@mapersis.test')->first());
        $rows = Livewire::test(AttendanceRecap::class)->set('classroomId', $this->class4a->id)->instance()->rows();

        $row = $rows->firstWhere('name', $student->name);
        $this->assertSame(['H' => 3, 'S' => 1, 'I' => 0, 'A' => 0], $row['counts']);
        $this->assertSame(75.0, $row['rate']);
    }
}
