<?php

namespace Tests\Feature\Auth;

use App\Auth\TrustedDevices;
use App\Filament\Account\DevicesAndSessions;
use App\Filament\Auth\Login;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Notifications\Auth\EmailOtpCode;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/** "Ingat perangkat" + halaman "Perangkat & sesi" (docs 06 §2, keputusan S3). */
class TrustedDevicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Notification::fake();
        Filament::setCurrentPanel('admin');
    }

    private function userWithRole(string $role, string $email = 'guru@mapersis.test'): User
    {
        $user = User::factory()->create(['email' => $email, 'password' => 'rahasia-benar']);
        $user->assignRole($role);

        return $user;
    }

    private function lastOtp(User $user): string
    {
        return Notification::sent($user, EmailOtpCode::class)->last()->code;
    }

    /** Password → kode OTP (+ centang ingat perangkat). Mengembalikan token cookie bila ada. */
    private function loginWithOtp(User $user, bool $rememberDevice): ?string
    {
        $component = Livewire::test(Login::class)
            ->set('data.email', $user->email)
            ->set('data.password', 'rahasia-benar')
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertGuest();

        $component
            ->set('data.multiFactor.email_code.code', $this->lastOtp($user))
            ->set('data.multiFactor.rememberDevice', $rememberDevice)
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);

        return Cookie::queued(app(TrustedDevices::class)->cookieName($user))?->getValue();
    }

    public function test_remember_duration_follows_role(): void
    {
        $devices = app(TrustedDevices::class);

        $this->assertSame(7, $devices->durationDaysFor($this->userWithRole(Roles::WALI_KELAS, 'a@x.test')));
        $this->assertSame(30, $devices->durationDaysFor($this->userWithRole(Roles::ORTU, 'b@x.test')));
        $this->assertSame(0, $devices->durationDaysFor($this->userWithRole(Roles::SUPER_ADMIN, 'c@x.test')));

        $both = $this->userWithRole(Roles::GURU_MAPEL, 'd@x.test');
        $both->assignRole(Roles::ORTU);
        $this->assertSame(7, $devices->durationDaysFor($both), 'Guru yang juga ortu memakai durasi staf (lebih pendek).');
    }

    public function test_remembered_device_skips_otp_on_next_login(): void
    {
        $user = $this->userWithRole(Roles::WALI_KELAS);

        $token = $this->loginWithOtp($user, rememberDevice: true);

        $this->assertNotNull($token);
        $device = TrustedDevice::sole();
        $this->assertSame(hash('sha256', $token), $device->token_hash, 'Database hanya menyimpan hash token.');
        $this->assertTrue($device->expires_at->between(now()->addDays(7)->subMinute(), now()->addDays(7)->addMinute()));

        Auth::logout();
        $otpCountBefore = Notification::sent($user, EmailOtpCode::class)->count();

        Livewire::withCookies([app(TrustedDevices::class)->cookieName($user) => $token])
            ->test(Login::class)
            ->set('data.email', $user->email)
            ->set('data.password', 'rahasia-benar')
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);
        $this->assertSame($otpCountBefore, Notification::sent($user, EmailOtpCode::class)->count(), 'Tidak ada OTP baru.');
    }

    public function test_without_ticking_remember_no_device_is_stored(): void
    {
        $user = $this->userWithRole(Roles::WALI_KELAS);

        $this->assertNull($this->loginWithOtp($user, rememberDevice: false));
        $this->assertSame(0, TrustedDevice::count());
    }

    public function test_remember_flag_sent_at_password_step_is_ignored(): void
    {
        $user = $this->userWithRole(Roles::WALI_KELAS);

        Livewire::test(Login::class)
            ->set('data.email', $user->email)
            ->set('data.password', 'rahasia-benar')
            ->set('data.multiFactor.rememberDevice', true)
            ->call('authenticate');

        $this->assertGuest();
        $this->assertSame(0, TrustedDevice::count());
    }

    public function test_super_admin_devices_are_never_trusted(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $devices = app(TrustedDevices::class);

        $this->assertNull($devices->trust($admin, Request::create('/')));

        // Perangkat lama dari sebelum dinaikkan jadi Super Admin juga tidak berlaku lagi.
        $teacher = $this->userWithRole(Roles::WALI_KELAS, 'naik@mapersis.test');
        $devices->trust($teacher, Request::create('/'));
        $token = Cookie::queued($devices->cookieName($teacher))->getValue();
        $teacher->syncRoles([Roles::SUPER_ADMIN]);

        $request = Request::create('/', cookies: [$devices->cookieName($teacher) => $token]);
        $this->assertFalse($devices->isTrusted($teacher->fresh(), $request));
    }

    public function test_device_trust_expires_and_cookie_of_another_user_is_useless(): void
    {
        $devices = app(TrustedDevices::class);
        $parent = $this->userWithRole(Roles::ORTU, 'ortu@mapersis.test');
        $other = $this->userWithRole(Roles::ORTU, 'ortu2@mapersis.test');

        $devices->trust($parent, Request::create('/'));
        $token = Cookie::queued($devices->cookieName($parent))->getValue();

        $this->assertTrue($devices->isTrusted($parent, Request::create('/', cookies: [$devices->cookieName($parent) => $token])));
        $this->assertFalse($devices->isTrusted($other, Request::create('/', cookies: [$devices->cookieName($other) => $token])));

        $this->travel(31)->days();
        $this->assertFalse($devices->isTrusted($parent, Request::create('/', cookies: [$devices->cookieName($parent) => $token])));
    }

    public function test_changing_password_forgets_all_devices(): void
    {
        $user = $this->userWithRole(Roles::WALI_KELAS);
        app(TrustedDevices::class)->trust($user, Request::create('/'));

        $user->update(['password' => 'password-baru-yang-panjang']);

        $this->assertSame(0, TrustedDevice::query()->active()->count());
    }

    public function test_devices_page_lists_and_forgets_only_own_devices(): void
    {
        $devices = app(TrustedDevices::class);
        $user = $this->userWithRole(Roles::WALI_KELAS);
        $intruder = $this->userWithRole(Roles::WALI_KELAS, 'lain@mapersis.test');

        $own = $devices->trust($user, Request::create('/', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (Linux; Android 14) Chrome/130.0 Mobile Safari/537.36']));
        $foreign = $devices->trust($intruder, Request::create('/'));

        $this->actingAs($user)->get(DevicesAndSessions::getUrl(panel: 'admin'))
            ->assertOk()
            ->assertSee('Perangkat yang diingat')
            ->assertSee('Chrome di Android');

        Livewire::actingAs($user)->test(DevicesAndSessions::class)
            ->callAction('forgetDevice', arguments: ['device' => $foreign->id])
            ->callAction('forgetDevice', arguments: ['device' => $own->id]);

        $this->assertNotNull($own->fresh()->revoked_at);
        $this->assertNull($foreign->fresh()->revoked_at, 'Perangkat milik user lain tidak boleh tersentuh.');
    }

    public function test_sign_out_everywhere_else_forgets_all_devices(): void
    {
        $user = $this->userWithRole(Roles::ORTU, 'ortu@mapersis.test');
        app(TrustedDevices::class)->trust($user, Request::create('/'));
        Filament::setCurrentPanel('ortu');

        Livewire::actingAs($user)->test(DevicesAndSessions::class)
            ->callAction('signOutEverywhereElse');

        $this->assertSame(0, TrustedDevice::query()->active()->count());
    }
}
