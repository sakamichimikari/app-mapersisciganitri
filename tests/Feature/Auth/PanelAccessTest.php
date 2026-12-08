<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Lapis 1 otorisasi (docs 05 §4, 08 §6): matriks role × panel.
 */
class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    /** @return array<string, array{0: list<string>, 1: bool, 2: bool}> */
    public static function roleMatrix(): array
    {
        return [
            'super admin' => [[Roles::SUPER_ADMIN], true, false],
            'kepala sekolah' => [[Roles::KEPALA_SEKOLAH], true, false],
            'admin konten' => [[Roles::ADMIN_KONTEN], true, false],
            'wali kelas' => [[Roles::WALI_KELAS], true, false],
            'guru mapel' => [[Roles::GURU_MAPEL], true, false],
            'ortu' => [[Roles::ORTU], false, true],
            'guru yang juga ortu' => [[Roles::WALI_KELAS, Roles::ORTU], true, true],
            'tanpa role' => [[], false, false],
        ];
    }

    /** @param list<string> $roles */
    #[DataProvider('roleMatrix')]
    public function test_can_access_panel_follows_role(array $roles, bool $admin, bool $ortu): void
    {
        $user = User::factory()->create();
        $user->syncRoles($roles);

        $this->assertSame($admin, $user->canAccessPanel(Filament::getPanel('admin')), 'admin');
        $this->assertSame($ortu, $user->canAccessPanel(Filament::getPanel('ortu')), 'ortu');
    }

    public function test_parent_is_forbidden_from_admin_panel_over_http(): void
    {
        $parent = User::factory()->create();
        $parent->assignRole(Roles::ORTU);

        $this->actingAs($parent)->get('/admin')->assertRedirect(route('home'));
    }

    public function test_staff_is_forbidden_from_parent_panel_over_http(): void
    {
        $teacher = User::factory()->create();
        $teacher->assignRole(Roles::WALI_KELAS);

        $this->actingAs($teacher)->get('/ortu')->assertRedirect(route('home'));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/ortu')->assertRedirect('/ortu/login');
    }

    public function test_super_admin_is_granted_every_ability_via_gate(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Roles::SUPER_ADMIN);
        $teacher = User::factory()->create();
        $teacher->assignRole(Roles::WALI_KELAS);

        $this->assertTrue($admin->can('ViewAny:Role'));
        $this->assertFalse($teacher->can('ViewAny:Role'));
    }

    public function test_only_super_admin_can_open_role_management(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Roles::SUPER_ADMIN);
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP'); // Super Admin wajib TOTP
        $teacher = User::factory()->create();
        $teacher->assignRole(Roles::WALI_KELAS);

        $this->actingAs($admin)->get('/admin/shield/roles')->assertOk();
        $this->actingAs($teacher)->get('/admin/shield/roles')->assertForbidden();
    }

    public function test_role_seeder_is_idempotent(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertSame(count(Roles::labels()), Role::count());
    }
}
