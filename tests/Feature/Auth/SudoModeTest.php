<?php

namespace Tests\Feature\Auth;

use App\Auth\SudoMode;
use App\Filament\Account\ConfirmIdentity;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Models\User;
use App\Notifications\Auth\EmailOtpCode;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Sudo mode: konfirmasi ulang 10 menit untuk aksi sensitif (docs 06 §3, 08 C4). */
class SudoModeTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Notification::fake();
        Filament::setCurrentPanel('admin');
    }

    private function superAdmin(): User
    {
        $admin = User::factory()->create(['password' => 'rahasia-benar']);
        $admin->assignRole(Roles::SUPER_ADMIN);
        $admin->saveAppAuthenticationSecret(self::SECRET);

        return $admin->fresh();
    }

    private function totp(): string
    {
        return (new Google2FA)->getCurrentOtp(self::SECRET);
    }

    public function test_even_super_admin_must_confirm_before_editing_roles(): void
    {
        $admin = $this->superAdmin();
        $role = Role::findByName(Roles::WALI_KELAS);

        $this->actingAs($admin)
            ->get("/admin/shield/roles/{$role->id}/edit")
            ->assertRedirectContains('/admin/konfirmasi-identitas?back=');

        $this->actingAs($admin)->get('/admin/shield/roles')->assertOk(); // melihat daftar tetap boleh
    }

    public function test_confirming_with_password_and_totp_unlocks_for_ten_minutes(): void
    {
        $admin = $this->superAdmin();
        $role = Role::findByName(Roles::WALI_KELAS);
        $editUrl = "/admin/shield/roles/{$role->id}/edit";

        Livewire::actingAs($admin)
            ->withQueryParams(['back' => url($editUrl)])
            ->test(ConfirmIdentity::class)
            ->set('data.password', 'rahasia-benar')
            ->set('data.code', $this->totp())
            ->call('confirm')
            ->assertHasNoErrors()
            ->assertRedirect($editUrl);

        Notification::assertNothingSentTo($admin, EmailOtpCode::class); // pengguna TOTP tidak dikirimi email
        $this->assertTrue(app(SudoMode::class)->isActive($admin));

        $this->actingAs($admin)->get($editUrl)->assertOk();

        $this->travel(SudoMode::MINUTES + 1)->minutes();
        $this->assertFalse(app(SudoMode::class)->isActive($admin));
    }

    public function test_wrong_password_or_code_is_rejected_and_rate_limited(): void
    {
        $admin = $this->superAdmin();

        $page = Livewire::actingAs($admin)->test(ConfirmIdentity::class);

        $page->set('data.password', 'salah')->set('data.code', $this->totp())->call('confirm')->assertHasErrors('data.code');
        $page->set('data.password', 'rahasia-benar')->set('data.code', '000000')->call('confirm')->assertHasErrors('data.code');

        for ($i = 0; $i < ConfirmIdentity::MAX_ATTEMPTS; $i++) {
            $page->set('data.password', 'salah')->call('confirm');
        }

        $page->set('data.password', 'rahasia-benar')->set('data.code', $this->totp())->call('confirm')
            ->assertNotified('Terlalu banyak percobaan');

        $this->assertFalse(app(SudoMode::class)->isActive($admin));
    }

    public function test_email_otp_users_get_a_code_by_email(): void
    {
        $parent = User::factory()->create(['password' => 'rahasia-benar']);
        $parent->assignRole(Roles::ORTU);
        Filament::setCurrentPanel('ortu');

        $page = Livewire::actingAs($parent)->test(ConfirmIdentity::class);

        $code = Notification::sent($parent, EmailOtpCode::class)->last()->code;

        $page->set('data.password', 'rahasia-benar')->set('data.code', $code)->call('confirm')
            ->assertHasNoErrors()
            ->assertRedirect(Filament::getPanel('ortu')->getUrl());

        $this->assertTrue(app(SudoMode::class)->isActive($parent));
    }

    public function test_back_url_cannot_point_outside_the_panel(): void
    {
        $admin = $this->superAdmin();

        Livewire::actingAs($admin)
            ->withQueryParams(['back' => 'https://jahat.example/phishing'])
            ->test(ConfirmIdentity::class)
            ->set('data.password', 'rahasia-benar')
            ->set('data.code', $this->totp())
            ->call('confirm')
            ->assertRedirect(Filament::getPanel('admin')->getUrl());
    }

    public function test_saving_a_role_after_confirmation_expired_is_blocked(): void
    {
        $admin = $this->superAdmin();
        $role = Role::create(['name' => 'piket', 'guard_name' => 'web']);
        $this->actingAs($admin);
        app(SudoMode::class)->confirm($admin);

        $page = Livewire::test(EditRole::class, ['record' => $role->getKey()]);

        $this->travel(SudoMode::MINUTES + 1)->minutes();

        $page->set('data.name', 'piket_diubah')->call('save')
            ->assertNotified('Konfirmasi identitas dulu');

        $this->assertSame('piket', $role->fresh()->name);
    }

    public function test_deleting_a_role_requires_confirmation(): void
    {
        $admin = $this->superAdmin();
        $role = Role::create(['name' => 'sementara', 'guard_name' => 'web']);
        $this->actingAs($admin);

        Livewire::test(ListRoles::class)
            ->callTableAction(DeleteAction::class, $role)
            ->assertNotified('Konfirmasi identitas dulu');
        $this->assertNotNull(Role::find($role->getKey()));

        app(SudoMode::class)->confirm($admin);

        Livewire::test(ListRoles::class)->callTableAction(DeleteAction::class, $role);
        $this->assertNull(Role::find($role->getKey()));
    }

    public function test_confirmation_belongs_to_one_user_only(): void
    {
        $admin = $this->superAdmin();
        $other = $this->superAdmin();

        app(SudoMode::class)->confirm($admin);

        $this->assertTrue(app(SudoMode::class)->isActive($admin));
        $this->assertFalse(app(SudoMode::class)->isActive($other));
    }
}
