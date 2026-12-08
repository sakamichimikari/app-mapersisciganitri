<?php

namespace Tests\Feature;

use App\Academic\ChangeRequests;
use App\Auth\SudoMode;
use App\Filament\Ortu\Pages\RequestDataChange;
use App\Filament\Resources\ChangeRequests\Pages\ListChangeRequests;
use App\Filament\Resources\ChangeRequests\Pages\ViewChangeRequest;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\Classroom;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\DemoAcademicSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** Pengajuan perubahan data: ortu → wali kelas → operator (keputusan #7; 08 C2, C12). */
class ChangeRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $parent;

    private User $homeroom;

    private User $admin;

    private Student $child;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        foreach ([Roles::WALI_KELAS => 'wali.kelas', Roles::GURU_MAPEL => 'guru.mapel', Roles::ORTU => 'ortu'] as $role => $local) {
            User::factory()->create(['email' => "{$local}@mapersis.test"])->assignRole($role);
        }
        $this->seed(DemoAcademicSeeder::class);

        $this->parent = User::where('email', 'ortu@mapersis.test')->first();
        $this->homeroom = User::where('email', 'wali.kelas@mapersis.test')->first();
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Roles::SUPER_ADMIN);
        $this->admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->child = Student::visibleToGuardian($this->parent)->first();
    }

    private function submitAsParent(array $student = [], array $guardian = []): void
    {
        Filament::setCurrentPanel('ortu');
        $page = Livewire::actingAs($this->parent)->test(RequestDataChange::class, ['student' => $this->child->ulid]);
        foreach ($student as $field => $value) {
            $page->set("data.student.{$field}", $value);
        }
        foreach ($guardian as $field => $value) {
            $page->set("data.guardian.{$field}", $value);
        }
        $page->call('submit')->assertHasNoErrors();
    }

    public function test_full_flow_parent_teacher_operator_applies_changes(): void
    {
        $this->submitAsParent(['address' => 'Jl. Kenanga No. 7', 'rt' => '03'], ['phone' => '081299998888']);

        $request = ChangeRequest::sole();
        $this->assertSame('menunggu', $request->status);
        $this->assertSame(['student.address', 'student.rt', 'guardian.phone'], array_keys($request->payload));
        $this->assertStringNotContainsString('Kenanga', (string) DB::table('change_requests')->value('payload'), 'Payload terenkripsi.');
        $this->assertStringNotContainsString('Kenanga', json_encode(AuditLog::pluck('changes')));

        // Data belum berubah sebelum disetujui.
        $this->assertNotSame('Jl. Kenanga No. 7', $this->child->fresh()->address);

        Filament::setCurrentPanel('admin');
        Livewire::actingAs($this->homeroom)->test(ViewChangeRequest::class, ['record' => $request->id])
            ->assertActionHidden('approve')
            ->callAction('verify');
        $this->assertSame('diverifikasi', $request->fresh()->status);

        Livewire::actingAs($this->admin)->test(ViewChangeRequest::class, ['record' => $request->id])
            ->callAction('approve');

        $this->assertSame('disetujui', $request->fresh()->status);
        $this->assertSame('Jl. Kenanga No. 7', $this->child->fresh()->address);
        $this->assertSame('03', $this->child->fresh()->rt);
        $this->assertSame('081299998888', Guardian::where('user_id', $this->parent->id)->first()->phone);
    }

    public function test_fields_outside_the_allowlist_are_ignored(): void
    {
        $guardian = Guardian::where('user_id', $this->parent->id)->first();

        $request = app(ChangeRequests::class)->submit($this->parent, $this->child, $guardian, [
            'student.address' => 'Alamat baru',
            'student.status' => 'lulus',
            'student.nisn' => '9999999999',
            'student.name' => 'Nama Palsu',
            'guardian.email' => 'penyerang@contoh.test',
        ]);

        $this->assertSame(['student.address'], array_keys($request->payload));
    }

    public function test_tampered_payload_cannot_change_protected_fields_on_approval(): void
    {
        $guardian = Guardian::where('user_id', $this->parent->id)->first();
        $request = ChangeRequest::create([
            'student_id' => $this->child->id, 'guardian_id' => $guardian->id, 'requested_by' => $this->parent->id,
            'payload' => ['student.status' => ['lama' => 'aktif', 'baru' => 'lulus'], 'student.address' => ['lama' => null, 'baru' => 'Jl. Sah']],
            'status' => 'diverifikasi',
        ]);

        app(ChangeRequests::class)->approve($request, $this->admin);

        $this->assertSame('aktif', $this->child->fresh()->status);
        $this->assertSame('Jl. Sah', $this->child->fresh()->address);
    }

    public function test_only_one_open_request_per_child_and_no_empty_requests(): void
    {
        $guardian = Guardian::where('user_id', $this->parent->id)->first();
        $service = app(ChangeRequests::class);

        try {
            $service->submit($this->parent, $this->child, $guardian, ['student.address' => $this->child->address]);
            $this->fail('Pengajuan tanpa perubahan harus ditolak.');
        } catch (ValidationException) {
        }

        $service->submit($this->parent, $this->child, $guardian, ['student.address' => 'Alamat A']);
        $this->expectException(ValidationException::class);
        $service->submit($this->parent, $this->child, $guardian, ['student.address' => 'Alamat B']);
    }

    public function test_parent_cannot_request_changes_for_someone_elses_child(): void
    {
        $other = Classroom::where('name', '1A')->first()->students->first();
        Filament::setCurrentPanel('ortu');

        $this->actingAs($this->parent)->get("/ortu/anak/{$other->ulid}/ubah-data")->assertNotFound();
    }

    public function test_only_the_homeroom_teacher_of_that_class_can_verify(): void
    {
        $guardian = Guardian::where('user_id', $this->parent->id)->first();
        $request = app(ChangeRequests::class)->submit($this->parent, $this->child, $guardian, ['student.address' => 'Alamat baru']);

        $otherTeacher = User::factory()->create();
        $otherTeacher->assignRole(Roles::WALI_KELAS);
        Classroom::where('name', '1A')->update(['homeroom_teacher_id' => $otherTeacher->id]);
        // Guru lain yang juga MENGAJAR di kelas anak tetap tidak boleh memverifikasi.
        $this->child->currentClassroom()->teachingAssignments()->create(['user_id' => $otherTeacher->id, 'subject_id' => Subject::first()->id]);

        $this->assertFalse(app(ChangeRequests::class)->canVerify($otherTeacher, $request));
        $this->assertTrue(app(ChangeRequests::class)->canVerify($this->homeroom, $request));

        $this->expectException(HttpException::class);
        app(ChangeRequests::class)->approve($request, $this->homeroom); // wali kelas bukan operator
    }

    public function test_rejection_records_reason_visible_to_parent(): void
    {
        $guardian = Guardian::where('user_id', $this->parent->id)->first();
        $request = app(ChangeRequests::class)->submit($this->parent, $this->child, $guardian, ['student.address' => 'Alamat tidak jelas']);

        Filament::setCurrentPanel('admin');
        Livewire::actingAs($this->homeroom)->test(ViewChangeRequest::class, ['record' => $request->id])
            ->callAction('reject', data: ['reason' => 'Mohon lampirkan foto KK terbaru.']);

        $this->assertSame('ditolak', $request->fresh()->status);

        Filament::setCurrentPanel('ortu');
        Livewire::actingAs($this->parent)->test(RequestDataChange::class, ['student' => $this->child->ulid])
            ->assertSee('Mohon lampirkan foto KK terbaru.');
    }

    public function test_dapodik_export_requires_identity_confirmation_and_marks_requests(): void
    {
        $guardian = Guardian::where('user_id', $this->parent->id)->first();
        $request = app(ChangeRequests::class)->submit($this->parent, $this->child, $guardian, ['student.address' => '=HYPERLINK("http://jahat")']);
        $request->update(['status' => 'disetujui', 'reviewed_at' => now()]);

        Filament::setCurrentPanel('admin');
        $this->actingAs($this->admin);
        Livewire::test(ListChangeRequests::class)->callAction('exportDapodik')->assertNotified('Konfirmasi identitas dulu');
        $this->assertNull($request->fresh()->exported_at);

        app(SudoMode::class)->confirm($this->admin);
        Livewire::test(ListChangeRequests::class)->callAction('exportDapodik')->assertFileDownloaded();
        $this->assertNotNull($request->fresh()->exported_at);
    }

    public function test_teacher_list_only_shows_own_class_requests(): void
    {
        $guardian = Guardian::where('user_id', $this->parent->id)->first();
        app(ChangeRequests::class)->submit($this->parent, $this->child, $guardian, ['student.address' => 'Alamat baru']);
        $otherTeacher = User::factory()->create();
        $otherTeacher->assignRole(Roles::WALI_KELAS);

        Filament::setCurrentPanel('admin');
        $this->actingAs($this->homeroom)->get('/admin/pengajuan-data')->assertOk()->assertSee($this->child->name);
        $this->actingAs($otherTeacher)->get('/admin/pengajuan-data')->assertOk()->assertDontSee($this->child->name);
    }
}
