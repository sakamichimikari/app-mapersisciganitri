<?php

namespace Tests\Feature\Auth;

use App\Academic\ChangeRequests;
use App\Auth\TrustedDevices;
use App\Models\ChangeRequest;
use App\Models\Classroom;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\DemoAcademicSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Perbaikan Gelombang 2 hasil audit keamanan 14 Nov 2026 (docs/security-reports/REPORT-2026-11-14.md).
 * Tiap test mengunci satu temuan SEC-xx supaya tidak kembali.
 */
class HardeningWave2Test extends TestCase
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
            User::factory()->create(['email' => "{$local}@sdn110.test"])->assignRole($role);
        }
        $this->seed(DemoAcademicSeeder::class);

        $this->parent = User::where('email', 'ortu@sdn110.test')->first();
        $this->homeroom = User::where('email', 'wali.kelas@sdn110.test')->first();
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Roles::SUPER_ADMIN);
        $this->admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->child = Student::visibleToGuardian($this->parent)->first();
    }

    private function request(array $attributes = []): ChangeRequest
    {
        $guardian = Guardian::where('user_id', $this->parent->id)->first();

        return ChangeRequest::create([
            'student_id' => $this->child->id,
            'guardian_id' => $guardian->id,
            'requested_by' => $this->parent->id,
            'payload' => ['student.address' => ['lama' => null, 'baru' => 'Jl. Baru 1']],
            'status' => 'menunggu',
            ...$attributes,
        ]);
    }

    // ---- SEC-44: status akun ----------------------------------------------------------------------------

    public function test_new_accounts_are_active_by_default(): void
    {
        $this->assertTrue(User::factory()->create()->fresh()->isActive());
        $this->assertSame('active', $this->homeroom->fresh()->status);
    }

    public function test_suspended_account_cannot_access_any_panel(): void
    {
        $guruOrtu = User::factory()->create();
        $guruOrtu->assignRole(Roles::WALI_KELAS, Roles::ORTU);

        $this->assertTrue($guruOrtu->canAccessPanel(Filament::getPanel('admin')));
        $this->assertTrue($guruOrtu->canAccessPanel(Filament::getPanel('ortu')));

        $guruOrtu->suspend();

        $this->assertFalse($guruOrtu->fresh()->canAccessPanel(Filament::getPanel('admin')));
        $this->assertFalse($guruOrtu->fresh()->canAccessPanel(Filament::getPanel('ortu')));
    }

    public function test_suspended_account_with_a_live_session_is_rejected_on_the_next_request(): void
    {
        $this->homeroom->suspend();

        $this->actingAs($this->homeroom->fresh())->get('/admin')->assertForbidden();
    }

    public function test_suspending_revokes_trusted_devices_and_rotates_remember_token(): void
    {
        $request = Request::create('/admin/login', 'POST', server: ['REMOTE_ADDR' => '203.0.113.5', 'HTTP_USER_AGENT' => 'Uji']);
        app(TrustedDevices::class)->trust($this->homeroom, $request);
        $this->assertSame(1, TrustedDevice::where('user_id', $this->homeroom->id)->active()->count());
        $before = $this->homeroom->fresh()->remember_token;

        $this->homeroom->suspend();

        $this->assertSame(0, TrustedDevice::where('user_id', $this->homeroom->id)->active()->count());
        $this->assertNotSame($before, $this->homeroom->fresh()->remember_token);
    }

    public function test_status_cannot_be_mass_assigned(): void
    {
        $user = User::factory()->create();
        $user->fill(['status' => 'suspended', 'name' => 'Nama Baru'])->save();

        $this->assertSame('active', $user->fresh()->status);
        $this->assertSame('Nama Baru', $user->fresh()->name);
    }

    public function test_reactivating_restores_access(): void
    {
        $this->homeroom->suspend();
        $this->homeroom->fresh()->activate();

        $this->assertTrue($this->homeroom->fresh()->canAccessPanel(Filament::getPanel('admin')));
    }

    // ---- SEC-42: pemisahan pemohon / verifikator / penyetuju ---------------------------------------------

    public function test_homeroom_teacher_cannot_verify_their_own_request(): void
    {
        $request = $this->request(['requested_by' => $this->homeroom->id]);

        $this->assertFalse(app(ChangeRequests::class)->canVerify($this->homeroom, $request));
        $this->expectException(HttpException::class);
        app(ChangeRequests::class)->verify($request, $this->homeroom);
    }

    public function test_view_all_holder_cannot_verify_without_being_the_homeroom_teacher(): void
    {
        $request = $this->request();

        $this->assertFalse(app(ChangeRequests::class)->canVerify($this->admin, $request));
        $this->expectException(HttpException::class);
        app(ChangeRequests::class)->verify($request, $this->admin);
    }

    public function test_the_class_homeroom_teacher_can_still_verify(): void
    {
        $request = $this->request();

        app(ChangeRequests::class)->verify($request, $this->homeroom);

        $this->assertSame('diverifikasi', $request->fresh()->status);
        $this->assertSame($this->homeroom->id, $request->fresh()->verified_by);
    }

    public function test_approver_must_differ_from_requester_and_verifier(): void
    {
        $verifiedByApprover = $this->request(['status' => 'diverifikasi', 'verified_by' => $this->admin->id]);
        $requestedByApprover = $this->request(['status' => 'diverifikasi', 'verified_by' => $this->homeroom->id, 'requested_by' => $this->admin->id]);

        foreach ([$verifiedByApprover, $requestedByApprover] as $request) {
            try {
                app(ChangeRequests::class)->approve($request, $this->admin);
                $this->fail('Penyetuju yang sama dengan pemohon/verifikator harus ditolak.');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
            $this->assertSame('diverifikasi', $request->fresh()->status);
        }
    }

    public function test_an_independent_operator_can_approve(): void
    {
        $request = $this->request(['status' => 'diverifikasi', 'verified_by' => $this->homeroom->id]);

        app(ChangeRequests::class)->approve($request, $this->admin);

        $this->assertSame('disetujui', $request->fresh()->status);
        $this->assertSame('Jl. Baru 1', $this->child->fresh()->address);
    }

    public function test_request_from_a_revoked_guardian_is_not_applied(): void
    {
        $request = $this->request(['status' => 'diverifikasi', 'verified_by' => $this->homeroom->id]);
        $this->child->guardians()->updateExistingPivot($request->guardian_id, ['can_access_portal' => false, 'revoked_at' => now()]);

        try {
            app(ChangeRequests::class)->approve($request, $this->admin);
            $this->fail('Pengajuan wali yang aksesnya dicabut tidak boleh diterapkan.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->assertNotSame('Jl. Baru 1', $this->child->fresh()->address);
    }

    public function test_a_request_cannot_be_decided_twice(): void
    {
        $request = $this->request(['status' => 'diverifikasi', 'verified_by' => $this->homeroom->id]);
        $stale = ChangeRequest::find($request->id); // salinan lama, seperti request paralel

        app(ChangeRequests::class)->reject($request, $this->admin, 'Alasan');

        $this->expectException(HttpException::class);
        app(ChangeRequests::class)->approve($stale, $this->admin);
    }

    // ---- SEC-18: scope staf dan orang tua dipisah --------------------------------------------------------

    public function test_staff_who_are_also_parents_do_not_see_their_child_in_the_admin_scope(): void
    {
        $otherClassStudent = Classroom::where('name', '2A')->first()->students->first();
        $guardian = Guardian::create(['name' => 'Guru Merangkap Ortu', 'relation' => 'ibu', 'user_id' => $this->homeroom->id]);
        $otherClassStudent->guardians()->attach($guardian->id, ['can_access_portal' => true]);

        $this->assertFalse(Student::visibleToStaff($this->homeroom)->whereKey($otherClassStudent->id)->exists(), 'Anak sendiri tidak muncul di panel admin.');
        $this->assertTrue(Student::visibleToGuardian($this->homeroom)->whereKey($otherClassStudent->id)->exists(), 'Anak sendiri tetap terlihat di portal /ortu.');
        $this->assertSame(8, Student::visibleToStaff($this->homeroom)->count(), 'Siswa kelas yang diwalikan tetap terlihat.');
    }

    public function test_super_admin_sees_only_their_own_children_in_the_parent_portal(): void
    {
        $this->assertSame(0, Student::visibleToGuardian($this->admin)->count());
        $this->assertSame(48, Student::visibleToStaff($this->admin)->count());
    }

    // ---- SEC-20: peran bawaan hanya bisa diubah Super Admin ---------------------------------------------

    public function test_only_super_admin_can_modify_built_in_roles(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole(Roles::ADMIN_KONTEN);
        foreach (['Update:Role', 'Delete:Role'] as $permission) {
            $editor->givePermissionTo(Permission::findOrCreate($permission));
        }

        $superAdminRole = Role::findByName(Roles::SUPER_ADMIN);
        $custom = Role::create(['name' => 'koordinator_ekskul']);

        $this->assertFalse($editor->can('update', $superAdminRole));
        $this->assertFalse($editor->can('delete', $superAdminRole));
        $this->assertFalse($editor->can('update', Role::findByName(Roles::WALI_KELAS)));
        $this->assertTrue($editor->can('update', $custom), 'Role buatan sendiri tetap bisa diubah oleh pemegang izin.');
        $this->assertTrue($this->admin->can('update', $superAdminRole));
    }
}
