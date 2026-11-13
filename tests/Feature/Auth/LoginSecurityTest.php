<?php

namespace Tests\Feature\Auth;

use App\Auth\LoginLockout;
use App\Filament\Auth\Login;
use App\Models\User;
use App\Notifications\Auth\AccountLocked;
use App\Notifications\Auth\EmailOtpCode;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Lapisan auth kustom (docs 05 §1a, 06 §2): kunci akun/IP, TOTP wajib Super Admin.
 */
class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Notification::fake();
        Filament::setCurrentPanel('admin');
    }

    private function teacher(): User
    {
        $user = User::factory()->create(['email' => 'guru@sdn110.test', 'password' => 'rahasia-benar']);
        $user->assignRole(Roles::WALI_KELAS);

        return $user;
    }

    private function attemptLogin(string $email, string $password): Testable
    {
        // Login bawaan Filament membatasi 5 percobaan/menit per IP; dikosongkan agar test bisa
        // mensimulasikan 10 kegagalan berturut-turut (penguncian kita tetap dihitung terpisah).
        RateLimiter::clear('livewire-rate-limiter:'.sha1(Login::class.'|authenticate|127.0.0.1'));

        return Livewire::test(Login::class)
            ->set('data.email', $email)
            ->set('data.password', $password)
            ->call('authenticate');
    }

    public function test_correct_password_leads_to_email_otp_challenge(): void
    {
        $user = $this->teacher();

        $this->attemptLogin('guru@sdn110.test', 'rahasia-benar')->assertHasNoErrors();

        Notification::assertSentTo($user, EmailOtpCode::class);
        $this->assertGuest();
    }

    public function test_account_locks_after_ten_consecutive_failures_and_owner_is_emailed(): void
    {
        $user = $this->teacher();

        for ($i = 0; $i < LoginLockout::MAX_FAILURES; $i++) {
            $this->attemptLogin('guru@sdn110.test', 'salah')->assertHasErrors('data.email');
            RateLimiter::clear('school:auth:failures:ip:'.hash('sha256', '127.0.0.1'));
        }

        $this->assertTrue($user->fresh()->locked_until->isFuture());
        Notification::assertSentTo($user, AccountLocked::class);

        // Saat terkunci, password benar pun tidak memicu OTP.
        $this->attemptLogin('guru@sdn110.test', 'rahasia-benar')->assertNotified('Terlalu banyak percobaan masuk');
        Notification::assertNotSentTo($user, EmailOtpCode::class);

        $this->travel(LoginLockout::LOCK_MINUTES + 1)->minutes();
        RateLimiter::clear('school:auth:failures:ip:'.hash('sha256', '127.0.0.1'));

        $this->attemptLogin('guru@sdn110.test', 'rahasia-benar')->assertHasNoErrors();
        Notification::assertSentTo($user, EmailOtpCode::class);
    }

    public function test_ip_is_blocked_after_ten_failures_across_accounts(): void
    {
        $user = $this->teacher();

        for ($i = 0; $i < LoginLockout::MAX_FAILURES; $i++) {
            $this->attemptLogin("tidak-ada-{$i}@sdn110.test", 'salah');
        }

        $this->attemptLogin('guru@sdn110.test', 'rahasia-benar')->assertNotified('Terlalu banyak percobaan masuk');
        Notification::assertNotSentTo($user, EmailOtpCode::class);
        $this->assertNull($user->fresh()->locked_until, 'Akun pemilik sah tidak ikut terkunci.');
    }

    public function test_failures_must_be_consecutive_to_lock_the_account(): void
    {
        $user = $this->teacher();
        $lockout = app(LoginLockout::class);

        for ($i = 0; $i < LoginLockout::MAX_FAILURES - 1; $i++) {
            $lockout->recordFailure($user, '10.0.0.'.$i);
        }
        $lockout->recordSuccess($user);
        $lockout->recordFailure($user, '10.0.0.99');

        $this->assertNull($user->fresh()->locked_until);
    }

    public function test_super_admin_without_totp_is_sent_to_profile_to_set_it_up(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Roles::SUPER_ADMIN);

        $this->actingAs($admin)->get('/admin')->assertRedirect('/admin/profile');
        $this->actingAs($admin)->get('/admin/shield/roles')->assertRedirect('/admin/profile');
        $this->actingAs($admin)->get('/admin/profile')->assertOk();
    }

    public function test_super_admin_with_totp_must_use_totp_not_email(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Roles::SUPER_ADMIN);

        $this->assertTrue($admin->hasEmailAuthentication(), 'Sebelum TOTP: OTP email dipakai untuk masuk dan memasang TOTP.');

        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $admin = $admin->fresh();

        $this->assertFalse($admin->hasEmailAuthentication());
        $this->actingAs($admin)->get('/admin')->assertOk();

        $enabled = collect(Filament::getPanel('admin')->getMultiFactorAuthenticationProviders())
            ->filter(fn ($provider) => $provider->isEnabled($admin))
            ->values();
        $this->assertCount(1, $enabled);
        $this->assertInstanceOf(AppAuthentication::class, $enabled->first());
    }

    public function test_other_staff_are_not_forced_to_use_totp(): void
    {
        $teacher = $this->teacher();

        $this->actingAs($teacher)->get('/admin')->assertOk();
        $this->assertTrue($teacher->hasEmailAuthentication());
    }
}
