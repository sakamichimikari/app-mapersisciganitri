<?php

namespace Tests\Feature\Auth;

use App\Auth\LoginOtp;
use App\Auth\SudoMode;
use App\Filament\Account\ConfirmIdentity;
use App\Filament\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\SecuritySettings;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Auth\EmailOtpCode;
use App\Notifications\Auth\LoginOtpChanged;
use App\Support\ProductionPreflight;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Saklar global OTP email saat login (App\Auth\LoginOtp, keputusan user 14 Nov 2026). */
class LoginOtpToggleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Default aplikasi yang sebenarnya (TestCase menyalakannya untuk test lama).
        config(['security.login_otp_default' => false]);
        $this->seed(RoleSeeder::class);
        Notification::fake();
        Filament::setCurrentPanel('admin');
    }

    private function user(string $role, string $email = 'guru@mapersis.test'): User
    {
        $user = User::factory()->create(['email' => $email, 'password' => 'rahasia-benar']);
        $user->assignRole($role);

        return $user->fresh();
    }

    private function login(string $email): Testable
    {
        return Livewire::test(Login::class)
            ->set('data.email', $email)
            ->set('data.password', 'rahasia-benar')
            ->call('authenticate');
    }

    public function test_default_is_off_and_login_needs_only_a_password(): void
    {
        $this->assertFalse(app(LoginOtp::class)->enabled());
        $user = $this->user(Roles::WALI_KELAS);

        $this->login('guru@mapersis.test')->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);
        Notification::assertNotSentTo($user, EmailOtpCode::class);
    }

    public function test_switch_off_applies_to_super_admin_too(): void
    {
        $admin = $this->user(Roles::SUPER_ADMIN, 'admin@mapersis.test');

        $this->login('admin@mapersis.test');

        $this->assertAuthenticatedAs($admin);
        Notification::assertNotSentTo($admin, EmailOtpCode::class);
    }

    public function test_switch_on_requires_email_code_for_everyone(): void
    {
        app(LoginOtp::class)->set(true, null, 'cli');

        foreach ([[Roles::WALI_KELAS, 'guru@mapersis.test'], [Roles::SUPER_ADMIN, 'admin@mapersis.test']] as [$role, $email]) {
            $user = $this->user($role, $email);

            $this->login($email)->assertHasNoErrors();

            $this->assertGuest();
            Notification::assertSentTo($user, EmailOtpCode::class);
        }
    }

    public function test_switch_also_governs_the_parent_panel(): void
    {
        Filament::setCurrentPanel('ortu');
        $parent = $this->user(Roles::ORTU, 'ortu@mapersis.test');

        $this->login('ortu@mapersis.test');
        $this->assertAuthenticatedAs($parent);

        auth()->logout();
        app(LoginOtp::class)->set(true, null, 'cli');

        $this->login('ortu@mapersis.test');
        $this->assertGuest();
        Notification::assertSentTo($parent, EmailOtpCode::class);
    }

    public function test_only_super_admin_can_open_the_settings_page(): void
    {
        $this->actingAs($this->user(Roles::SUPER_ADMIN, 'admin@mapersis.test'))
            ->get('/admin/pengaturan-keamanan')->assertOk();

        foreach ([Roles::KEPALA_SEKOLAH, Roles::ADMIN_KONTEN, Roles::WALI_KELAS] as $i => $role) {
            $this->flushSession();
            $this->actingAs($this->user($role, "staf{$i}@mapersis.test"))
                ->get('/admin/pengaturan-keamanan')->assertForbidden();
        }
    }

    public function test_turning_on_requires_identity_confirmation(): void
    {
        $admin = $this->user(Roles::SUPER_ADMIN, 'admin@mapersis.test');

        Livewire::actingAs($admin)->test(SecuritySettings::class)
            ->callAction('enableOtp');

        $this->assertFalse(app(LoginOtp::class)->enabled(), 'Tanpa konfirmasi identitas saklar tidak boleh berubah.');
    }

    public function test_turning_off_requires_identity_confirmation(): void
    {
        app(LoginOtp::class)->set(true, null, 'cli');
        $admin = $this->user(Roles::SUPER_ADMIN, 'admin@mapersis.test');

        Livewire::actingAs($admin)->test(SecuritySettings::class)
            ->callAction('disableOtp');

        $this->assertTrue(app(LoginOtp::class)->enabled(), 'Tanpa konfirmasi identitas saklar tidak boleh berubah.');
    }

    public function test_the_method_that_flips_the_switch_is_not_callable_from_the_browser(): void
    {
        $admin = $this->user(Roles::SUPER_ADMIN, 'admin@mapersis.test');

        $this->expectException(MethodNotFoundException::class);

        Livewire::actingAs($admin)->test(SecuritySettings::class)->call('applySwitch', true);
    }

    public function test_non_super_admin_cannot_mount_the_actions_even_with_sudo(): void
    {
        $head = $this->user(Roles::KEPALA_SEKOLAH, 'kepsek@mapersis.test');
        $this->actingAs($head);
        app(SudoMode::class)->confirm($head);

        Livewire::actingAs($head)->test(SecuritySettings::class)->assertForbidden();

        $this->assertFalse(app(LoginOtp::class)->enabled());
    }

    public function test_super_admin_after_confirmation_can_turn_it_on_and_everyone_is_told(): void
    {
        $admin = $this->user(Roles::SUPER_ADMIN, 'admin@mapersis.test');
        $other = $this->user(Roles::SUPER_ADMIN, 'admin2@mapersis.test');
        $this->actingAs($admin);
        app(SudoMode::class)->confirm($admin);

        Livewire::actingAs($admin)->test(SecuritySettings::class)
            ->callAction('enableOtp')
            ->assertHasNoActionErrors();

        $this->assertTrue(app(LoginOtp::class)->enabled());
        $this->assertTrue(AuditLog::where('action', 'security.login_otp_enabled')->where('actor_id', $admin->id)->exists());
        Notification::assertSentTo([$admin, $other], LoginOtpChanged::class, fn ($n) => $n->enabled === true);
    }

    public function test_confirming_turn_on_never_turns_it_off_when_someone_else_already_did(): void
    {
        $admin = $this->user(Roles::SUPER_ADMIN, 'admin@mapersis.test');
        $this->actingAs($admin);
        app(SudoMode::class)->confirm($admin);

        $page = Livewire::actingAs($admin)->test(SecuritySettings::class);
        app(LoginOtp::class)->set(true, null, 'cli'); // Super Admin lain/CLI lebih dulu

        $page->callAction('enableOtp');

        $this->assertTrue(app(LoginOtp::class)->enabled());
    }

    public function test_turning_on_signs_out_every_other_session(): void
    {
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            ['id' => 'sesi-saya', 'user_id' => 1, 'payload' => '', 'last_activity' => time()],
            ['id' => 'sesi-lain', 'user_id' => 2, 'payload' => '', 'last_activity' => time()],
        ]);

        app(LoginOtp::class)->set(true, null, 'panel', 'sesi-saya');

        $this->assertSame(['sesi-saya'], DB::table('sessions')->pluck('id')->all());
    }

    public function test_a_stored_off_value_beats_an_on_default(): void
    {
        config(['security.login_otp_default' => true]);
        app(LoginOtp::class)->set(false, null, 'cli');

        $this->assertFalse(app(LoginOtp::class)->enabled());
        $this->assertFalse($this->user(Roles::WALI_KELAS)->hasEmailAuthentication());
    }

    public function test_missing_table_falls_back_to_default_but_other_errors_fail_closed(): void
    {
        Schema::drop('settings');
        $this->assertFalse(app(LoginOtp::class)->enabled(), 'Sebelum migrate: default.');

        (require database_path('migrations/2026_11_14_150000_create_settings_table.php'))->up();
        app(LoginOtp::class)->set(false, null, 'cli');
        // Tabel ada tetapi pembacaan gagal (mis. hak akses DB, lock): harus gagal TERTUTUP.
        Setting::retrieved(fn () => throw new \RuntimeException('simulasi gangguan baca'));

        try {
            $this->assertTrue(app(LoginOtp::class)->enabled(), 'Error baca selain tabel hilang harus gagal tertutup.');
        } finally {
            Setting::flushEventListeners();
        }
    }

    public function test_user_chosen_totp_is_still_required_while_email_otp_is_off(): void
    {
        $user = $this->user(Roles::WALI_KELAS);
        $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        $this->login('guru@mapersis.test')->assertHasNoErrors();

        $this->assertGuest();
    }

    public function test_artisan_command_can_recover_from_a_broken_mail_setup(): void
    {
        app(LoginOtp::class)->set(true, null, 'cli');

        $this->artisan('app:login-otp', ['state' => 'off'])->assertSuccessful();
        $this->assertFalse(app(LoginOtp::class)->enabled());
        $this->assertTrue(AuditLog::where('action', 'security.login_otp_disabled')->exists());

        $this->artisan('app:login-otp', ['state' => 'maybe'])->assertFailed();
    }

    public function test_sudo_confirmation_asks_only_the_password_while_off(): void
    {
        $admin = $this->user(Roles::SUPER_ADMIN, 'admin@mapersis.test');

        Livewire::actingAs($admin)->test(ConfirmIdentity::class)
            ->set('data.password', 'salah')
            ->call('confirm')
            ->assertHasErrors('data.password');
        $this->assertFalse(app(SudoMode::class)->isActive($admin));

        Livewire::actingAs($admin)->test(ConfirmIdentity::class)
            ->set('data.password', 'rahasia-benar')
            ->call('confirm')
            ->assertHasNoErrors();

        $this->assertTrue(app(SudoMode::class)->isActive($admin));
        Notification::assertNotSentTo($admin, EmailOtpCode::class);
    }

    public function test_sudo_confirmation_needs_the_email_code_while_on(): void
    {
        app(LoginOtp::class)->set(true, null, 'cli');
        $admin = $this->user(Roles::SUPER_ADMIN, 'admin@mapersis.test');

        Livewire::actingAs($admin)->test(ConfirmIdentity::class)
            ->set('data.password', 'rahasia-benar')
            ->set('data.code', '000000')
            ->call('confirm')
            ->assertHasErrors('data.code');

        $this->assertFalse(app(SudoMode::class)->isActive($admin));
    }

    public function test_preflight_warns_but_does_not_fail_while_off_in_production(): void
    {
        app()->detectEnvironment(fn () => 'production');

        $this->assertNotEmpty(app(ProductionPreflight::class)->warnings());

        app(LoginOtp::class)->set(true, null, 'cli');
        $this->assertSame([], app(ProductionPreflight::class)->warnings());
    }

    public function test_dashboard_warns_super_admin_only(): void
    {
        $admin = $this->user(Roles::SUPER_ADMIN, 'admin@mapersis.test');
        $teacher = $this->user(Roles::WALI_KELAS);

        Livewire::actingAs($admin)->test(Dashboard::class)->assertSee('Kode verifikasi (OTP) login sedang mati');
        Livewire::actingAs($teacher)->test(Dashboard::class)->assertDontSee('Kode verifikasi (OTP) login sedang mati');

        app(LoginOtp::class)->set(true, null, 'cli');
        Livewire::actingAs($admin)->test(Dashboard::class)->assertDontSee('Kode verifikasi (OTP) login sedang mati');
    }
}
