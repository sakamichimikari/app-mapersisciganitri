<?php

namespace Tests\Feature;

use App\Auth\SudoMode;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/** Menu Pengguna: akun guru & staf dikelola Super Admin dari panel. */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Roles::SUPER_ADMIN);
        $this->admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        Filament::setCurrentPanel('admin');
        $this->actingAs($this->admin);
        app(SudoMode::class)->confirm($this->admin);
    }

    public function test_operator_creates_a_teacher_account_with_a_role(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Siti Aminah',
                'email' => 'siti@contoh.test',
                'role_names' => [Roles::WALI_KELAS],
                'password' => 'kalimat-panjang-123',
                'password_confirmation' => 'kalimat-panjang-123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'siti@contoh.test')->first();
        $this->assertTrue($user->hasRole(Roles::WALI_KELAS));
        $this->assertTrue(Hash::check('kalimat-panjang-123', $user->password));
        $this->assertTrue(AuditLog::where('action', 'user.roles_changed')->exists());
    }

    public function test_parent_role_cannot_be_given_from_this_menu(): void
    {
        Livewire::test(CreateUser::class)
            ->assertSee('Akun orang tua/wali dibuat melalui Akademik > Undangan orang tua')
            ->fillForm([
                'name' => 'Penyusup', 'email' => 'x@contoh.test', 'role_names' => [Roles::ORTU],
                'password' => 'kalimat-panjang-123', 'password_confirmation' => 'kalimat-panjang-123',
            ])
            ->call('create')
            ->assertHasErrors();

        $this->assertNull(User::where('email', 'x@contoh.test')->first());
    }

    public function test_creating_requires_identity_confirmation(): void
    {
        // Tanpa konfirmasi: halaman langsung dialihkan ke Konfirmasi identitas.
        app(SudoMode::class)->forget();
        Livewire::test(CreateUser::class)->assertRedirect();

        // Konfirmasi habis saat form sedang diisi: simpan dibatalkan.
        app(SudoMode::class)->confirm($this->admin);
        $page = Livewire::test(CreateUser::class);
        app(SudoMode::class)->forget();
        $page
            ->fillForm([
                'name' => 'Guru', 'email' => 'guru@contoh.test', 'role_names' => [Roles::GURU_MAPEL],
                'password' => 'kalimat-panjang-123', 'password_confirmation' => 'kalimat-panjang-123',
            ])
            ->call('create')
            ->assertNotified('Konfirmasi identitas dulu');

        $this->assertNull(User::where('email', 'guru@contoh.test')->first());
    }

    public function test_editing_roles_keeps_parent_role_and_email_cannot_change(): void
    {
        $teacher = User::factory()->create(['email' => 'lama@contoh.test']);
        $teacher->assignRole([Roles::GURU_MAPEL, Roles::ORTU]);

        Livewire::test(EditUser::class, ['record' => $teacher->getRouteKey()])
            ->assertFormSet(['role_names' => [Roles::GURU_MAPEL]])
            ->fillForm(['role_names' => [Roles::WALI_KELAS], 'email' => 'baru@contoh.test'])
            ->call('save')
            ->assertHasNoFormErrors();

        $teacher->refresh();
        $this->assertSame('lama@contoh.test', $teacher->email);
        $this->assertTrue($teacher->hasRole(Roles::WALI_KELAS));
        $this->assertFalse($teacher->hasRole(Roles::GURU_MAPEL));
        $this->assertTrue($teacher->hasRole(Roles::ORTU), 'Peran ortu tidak boleh tersentuh');
    }

    public function test_operator_cannot_change_own_roles(): void
    {
        Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
            ->fillForm(['role_names' => [Roles::GURU_MAPEL]])
            ->call('save');

        $this->assertTrue($this->admin->fresh()->hasRole(Roles::SUPER_ADMIN));
        $this->assertFalse($this->admin->fresh()->hasRole(Roles::GURU_MAPEL));
    }

    public function test_revoke_access_removes_staff_roles_and_sessions(): void
    {
        $teacher = User::factory()->create();
        $teacher->assignRole([Roles::WALI_KELAS, Roles::ORTU]);
        $token = $teacher->remember_token;

        Livewire::test(ListUsers::class)->callTableAction('revokeAccess', $teacher);

        $teacher->refresh();
        $this->assertFalse($teacher->hasAnyRole(Roles::STAFF));
        $this->assertTrue($teacher->hasRole(Roles::ORTU));
        $this->assertNotSame($token, $teacher->remember_token);
        $this->assertTrue(AuditLog::where('action', 'user.access_revoked')->exists());
    }

    public function test_unlock_and_set_password(): void
    {
        $teacher = User::factory()->create();
        $teacher->assignRole(Roles::GURU_MAPEL);
        $teacher->forceFill(['locked_until' => now()->addMinutes(10)])->save();

        Livewire::test(ListUsers::class)->callTableAction('unlock', $teacher);
        $this->assertNull($teacher->fresh()->locked_until);

        Livewire::test(ListUsers::class)->callTableAction('setPassword', $teacher, [
            'password' => 'password-baru-yang-panjang', 'password_confirmation' => 'password-baru-yang-panjang',
        ]);
        $this->assertTrue(Hash::check('password-baru-yang-panjang', $teacher->fresh()->password));
        $this->assertTrue(AuditLog::where('action', 'user.password_set_by_operator')->exists());
    }

    public function test_suspend_and_activate(): void
    {
        $teacher = User::factory()->create();
        $teacher->assignRole(Roles::WALI_KELAS);

        Livewire::test(ListUsers::class)->callTableAction('suspend', $teacher);
        $this->assertFalse($teacher->fresh()->isActive());
        $this->assertFalse($teacher->fresh()->canAccessPanel(Filament::getPanel('admin')));
        $this->assertTrue($teacher->fresh()->hasRole(Roles::WALI_KELAS), 'Peran tetap');

        Livewire::test(ListUsers::class)->callTableAction('activate', $teacher);
        $this->assertTrue($teacher->fresh()->isActive());
        $this->assertTrue(AuditLog::where('action', 'user.suspended')->exists());
        $this->assertTrue(AuditLog::where('action', 'user.activated')->exists());
    }

    public function test_cannot_suspend_self(): void
    {
        Livewire::test(ListUsers::class)->assertTableActionHidden('suspend', $this->admin);
    }

    public function test_only_super_admin_can_open_the_menu(): void
    {
        $head = User::factory()->create();
        $head->assignRole(Roles::KEPALA_SEKOLAH);
        $this->actingAs($head);

        $this->assertFalse(UserResource::canViewAny());
        $this->get('/admin/pengguna')->assertForbidden();
    }
}
