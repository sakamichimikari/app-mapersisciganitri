<?php

namespace Tests\Feature\Auth;

use App\Academic\ChangeRequests;
use App\Auth\LoginLockout;
use App\Auth\Mfa\SchoolEmailAuthentication;
use App\Auth\SudoMode;
use App\Auth\TrustedDevices;
use App\Filament\Account\EditProfile;
use App\Filament\Resources\Classrooms\Pages\EditClassroom;
use App\Models\Attendance;
use App\Models\ChangeRequest;
use App\Models\Classroom;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Notifications\Auth\AccountLocked;
use App\Notifications\Auth\EmailAddressChanged;
use App\Notifications\Auth\EmailOtpCode;
use App\Notifications\Auth\NewDeviceLogin;
use App\Notifications\Auth\SuperAdminLoggedIn;
use App\Support\Roles;
use Database\Seeders\DemoAcademicSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SchoolProfileSeeder;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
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

        $this->actingAs($this->homeroom->fresh())->get('/admin')->assertRedirect(route('home'));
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

    // ---- SEC-06: email tidak bisa diganti sendiri; email lama diberi tahu --------------------------------

    public function test_profile_email_field_is_locked_and_ignored_on_save(): void
    {
        Filament::setCurrentPanel('admin');
        $email = $this->homeroom->email;

        $page = Livewire::actingAs($this->homeroom)
            ->test(EditProfile::class)
            ->assertFormFieldIsDisabled('email');

        // Field lain tetap bisa diubah.
        $page->set('data.name', 'Nama Sah Baru')->call('save')->assertHasNoFormErrors();
        $this->assertSame('Nama Sah Baru', $this->homeroom->fresh()->name);
        $this->assertSame($email, $this->homeroom->fresh()->email);

        // Manipulasi dari browser: nilai email tidak pernah sampai ke database.
        $page->set('data.email', 'penyerang@contoh.test')->call('save');
        $this->assertSame($email, $this->homeroom->fresh()->email, 'Email tidak boleh berubah lewat profil.');
    }

    public function test_changing_an_email_notifies_the_old_address_and_revokes_trusted_devices(): void
    {
        Notification::fake();
        $old = $this->homeroom->email;
        $request = Request::create('/admin/login', 'POST', server: ['REMOTE_ADDR' => '203.0.113.5', 'HTTP_USER_AGENT' => 'Uji']);
        app(TrustedDevices::class)->trust($this->homeroom, $request);

        $this->homeroom->update(['email' => 'budi.santoso@contoh.test']);

        Notification::assertSentOnDemand(EmailAddressChanged::class, function (EmailAddressChanged $mail, array $channels, AnonymousNotifiable $notifiable) use ($old): bool {
            return $notifiable->routes['mail'] === $old && $mail->maskedNewEmail === 'b***@contoh.test';
        });
        $this->assertSame(0, TrustedDevice::where('user_id', $this->homeroom->id)->active()->count());
    }

    public function test_changing_other_attributes_does_not_send_an_email_change_notice(): void
    {
        Notification::fake();

        $this->homeroom->update(['name' => 'Nama Lain']);

        Notification::assertNothingSent();
    }

    // ---- SEC-48: halaman publik tanpa sesi/cookie, kecuali kontak ---------------------------------------

    public function test_public_pages_set_no_cookies_and_create_no_session_rows(): void
    {
        config(['session.driver' => 'database']);
        $this->seed(SchoolProfileSeeder::class);

        foreach (['/', '/profil', '/berita', '/agenda', '/sitemap.xml'] as $url) {
            $response = $this->get($url)->assertOk();
            $this->assertSame([], $response->headers->getCookies(), "{$url} tidak boleh mengirim Set-Cookie.");
        }

        $this->assertSame(0, DB::table('sessions')->count(), 'Kunjungan ke halaman publik tidak boleh membuat baris sesi.');
    }

    public function test_contact_page_still_uses_a_session_for_its_form(): void
    {
        $this->seed(SchoolProfileSeeder::class);

        $response = $this->get('/kontak')->assertOk();

        $this->assertNotEmpty($response->headers->getCookies(), 'Form kontak (Livewire) butuh sesi dan CSRF.');
    }

    public function test_panel_login_pages_keep_their_session(): void
    {
        $this->assertNotEmpty($this->get('/admin/login')->headers->getCookies());
    }

    // ---- SEC-10: Content-Security-Policy bertahap -------------------------------------------------------

    public function test_csp_defaults_to_report_only_everywhere(): void
    {
        $this->seed(SchoolProfileSeeder::class);

        foreach (['/', '/kontak', '/admin/login', '/ortu/login'] as $url) {
            $response = $this->get($url);
            $csp = $response->headers->get('Content-Security-Policy-Report-Only');

            $this->assertNotNull($csp, "{$url} harus punya CSP report-only.");
            $this->assertNull($response->headers->get('Content-Security-Policy'), "{$url} belum boleh memblokir.");
            $this->assertStringContainsString("frame-ancestors 'none'", $csp);
            $this->assertStringContainsString("object-src 'none'", $csp);
            $this->assertStringContainsString("base-uri 'self'", $csp);
            $this->assertStringContainsString("form-action 'self'", $csp);
            $this->assertStringContainsString('https://challenges.cloudflare.com', $csp);
        }
    }

    public function test_csp_can_be_switched_to_enforce_or_off(): void
    {
        $this->seed(SchoolProfileSeeder::class);

        config(['security.csp_mode' => 'enforce']);
        $this->assertNotNull($this->get('/')->headers->get('Content-Security-Policy'));
        $this->assertNull($this->get('/')->headers->get('Content-Security-Policy-Report-Only'));

        config(['security.csp_mode' => 'off']);
        $this->assertNull($this->get('/')->headers->get('Content-Security-Policy'));
        $this->assertNull($this->get('/')->headers->get('Content-Security-Policy-Report-Only'));
    }

    // ---- SEC-19: policy eksplisit + strict authorization -------------------------------------------------

    public function test_admin_panel_rejects_models_without_a_policy(): void
    {
        $this->assertTrue(Filament::getPanel('admin')->isAuthorizationStrict());
    }

    public function test_teachers_cannot_manage_teaching_assignments_or_guardians_without_update_permission(): void
    {
        $guardian = Guardian::first();
        $assignment = TeachingAssignment::first();

        foreach ([$this->homeroom, User::where('email', 'guru.mapel@mapersis.test')->first()] as $teacher) {
            $this->assertTrue($teacher->can('viewAny', TeachingAssignment::class), 'Guru boleh melihat penugasan kelas yang bisa dilihatnya.');
            $this->assertFalse($teacher->can('create', TeachingAssignment::class));
            $this->assertFalse($teacher->can('delete', $assignment));
            $this->assertFalse($teacher->can('create', Guardian::class));
            $this->assertFalse($teacher->can('update', $guardian));
            $this->assertFalse($teacher->can('delete', $guardian));
        }

        $this->assertTrue($this->admin->can('create', TeachingAssignment::class));
        $this->assertTrue($this->admin->can('update', $guardian));
    }

    public function test_granting_the_update_permissions_enables_the_actions(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole(Roles::WALI_KELAS);
        foreach (['Update:Classroom', 'Update:Student'] as $permission) {
            $editor->givePermissionTo(Permission::findOrCreate($permission));
        }

        $this->assertTrue($editor->can('create', TeachingAssignment::class));
        $this->assertTrue($editor->can('update', Guardian::first()));
    }

    // ---- SEC-17: hapus kelas/tahun ajaran butuh sudo dan ditolak bila sudah ada data -------------------

    public function test_classroom_with_attendance_cannot_be_deleted_even_with_sudo(): void
    {
        $classroom = Classroom::where('name', '4A')->first();
        Attendance::create(['student_id' => $this->child->id, 'classroom_id' => $classroom->id, 'date' => today()->toDateString(), 'status' => 'H']);

        $this->assertTrue($classroom->hasRecords());
        $this->assertTrue($classroom->academicYear->hasRecords());

        Filament::setCurrentPanel('admin');
        app(SudoMode::class)->confirm($this->admin);

        Livewire::actingAs($this->admin)
            ->test(EditClassroom::class, ['record' => $classroom->getKey()])
            ->callAction(DeleteAction::class);

        $this->assertNotNull(Classroom::find($classroom->id), 'Kelas yang punya absensi tidak boleh terhapus.');
        $this->assertSame(1, Attendance::where('classroom_id', $classroom->id)->count());
    }

    public function test_empty_classroom_needs_sudo_to_be_deleted(): void
    {
        $classroom = Classroom::create(['academic_year_id' => Classroom::where('name', '4A')->first()->academic_year_id, 'grade' => 6, 'name' => '6Z']);
        $this->assertFalse($classroom->hasRecords());

        Filament::setCurrentPanel('admin');

        // Tanpa konfirmasi identitas: ditahan.
        Livewire::actingAs($this->admin)
            ->test(EditClassroom::class, ['record' => $classroom->getKey()])
            ->callAction(DeleteAction::class);
        $this->assertNotNull(Classroom::find($classroom->id));

        // Dengan konfirmasi identitas: terhapus.
        app(SudoMode::class)->confirm($this->admin);
        Livewire::actingAs($this->admin)
            ->test(EditClassroom::class, ['record' => $classroom->getKey()])
            ->callAction(DeleteAction::class);
        $this->assertNull(Classroom::find($classroom->id));
    }

    // ---- Super Admin hanya OTP email: kompensasi risiko -------------------------------------------------

    public function test_every_successful_super_admin_login_sends_an_email_notice(): void
    {
        Notification::fake();

        event(new Login('web', $this->admin, false));
        event(new Login('web', $this->admin, false));

        Notification::assertSentToTimes($this->admin, SuperAdminLoggedIn::class, 2);
        Notification::assertNotSentTo($this->admin, NewDeviceLogin::class);
    }

    public function test_regular_staff_do_not_get_the_super_admin_notice(): void
    {
        Notification::fake();

        event(new Login('web', $this->homeroom, false));

        Notification::assertNotSentTo($this->homeroom, SuperAdminLoggedIn::class);
    }

    public function test_super_admin_otp_expires_sooner_than_other_accounts(): void
    {
        Notification::fake();
        Filament::setCurrentPanel('admin');
        $provider = collect(Filament::getPanel('admin')->getMultiFactorAuthenticationProviders())
            ->first(fn ($p) => $p instanceof SchoolEmailAuthentication);

        $this->assertTrue($provider->sendCode($this->admin));
        $this->assertTrue($provider->sendCode($this->homeroom));
        $adminCode = Notification::sent($this->admin, EmailOtpCode::class)->last()->code;
        $teacherCode = Notification::sent($this->homeroom, EmailOtpCode::class)->last()->code;

        $this->assertSame(5, $provider->getCodeExpiryMinutes(), 'Masa berlaku panel tidak boleh ikut berubah.');

        $this->travel(SchoolEmailAuthentication::SUPER_ADMIN_EXPIRY_MINUTES + 1)->minutes();

        $this->assertFalse($provider->verifyCode($adminCode, $this->admin), 'Kode Super Admin sudah kedaluwarsa.');
        $this->assertTrue($provider->verifyCode($teacherCode, $this->homeroom), 'Kode guru masih berlaku (5 menit).');
    }

    public function test_super_admin_is_not_allowed_to_remember_devices(): void
    {
        $this->assertSame(0, app(TrustedDevices::class)->durationDaysFor($this->admin));
    }

    // ---- SEC-14: email penguncian akun dibatasi 1 per 24 jam --------------------------------------------

    public function test_account_locked_email_is_sent_at_most_once_per_day(): void
    {
        Notification::fake();
        $lockout = app(LoginLockout::class);

        for ($round = 0; $round < 2; $round++) {
            $this->homeroom->refresh(); // recordSuccess() memakai salinan lain; hindari atribut basi

            for ($i = 0; $i < LoginLockout::MAX_FAILURES; $i++) {
                $lockout->recordFailure($this->homeroom, '203.0.113.'.$round);
            }
            $this->assertNotNull($this->homeroom->fresh()->locked_until, "Putaran {$round}: akun tetap terkunci.");
            $lockout->recordSuccess($this->homeroom->fresh());
        }

        Notification::assertSentToTimes($this->homeroom, AccountLocked::class, 1);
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
