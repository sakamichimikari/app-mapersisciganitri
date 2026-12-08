<?php

namespace Tests\Feature\Auth;

use App\Filament\Auth\RequestPasswordReset;
use App\Models\User;
use App\Notifications\Auth\PasswordChanged;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Tests\TestCase;

/** Lupa password (docs 06 §2): jawaban seragam, tautan 30 menit, sekali pakai, tanpa bocoran akun. */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Notification::fake();
    }

    private function staff(string $email = 'guru@mapersis.test'): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->assignRole(Roles::WALI_KELAS);

        return $user;
    }

    private function request(string $panel, string $email)
    {
        Filament::setCurrentPanel($panel);

        return Livewire::test(RequestPasswordReset::class)->set('data.email', $email)->call('request');
    }

    public function test_reset_pages_exist_in_both_panels(): void
    {
        $this->get('/admin/password-reset/request')->assertOk();
        $this->get('/ortu/password-reset/request')->assertOk();
    }

    public function test_known_email_receives_a_reset_link(): void
    {
        $user = $this->staff();

        $this->request('admin', $user->email)->assertNotified('Permintaan diterima');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_unknown_email_gets_the_same_answer_and_nothing_is_sent(): void
    {
        $this->request('admin', 'tidak.ada@contoh.test')
            ->assertHasNoFormErrors()
            ->assertNotified('Permintaan diterima');

        Notification::assertNothingSent();
    }

    public function test_repeated_request_for_a_known_email_does_not_reveal_the_broker_throttle(): void
    {
        $user = $this->staff();

        $this->request('admin', $user->email)->assertNotified('Permintaan diterima');
        // Dalam 60 detik broker menolak diam-diam; jawaban untuk pengguna tetap sama.
        $this->request('admin', $user->email)->assertNotified('Permintaan diterima');

        Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
    }

    public function test_suspended_account_gets_the_same_answer_but_no_link(): void
    {
        $user = $this->staff();
        $user->suspend();

        $this->request('admin', $user->email)->assertNotified('Permintaan diterima');

        Notification::assertNothingSent();
    }

    public function test_parent_without_staff_role_gets_no_link_on_the_admin_panel(): void
    {
        $parent = User::factory()->create(['email' => 'ortu@mapersis.test']);
        $parent->assignRole(Roles::ORTU);

        $this->request('admin', $parent->email)->assertNotified('Permintaan diterima');

        Notification::assertNothingSent();
    }

    public function test_reset_link_lifetime_is_thirty_minutes_and_single_use(): void
    {
        $this->assertSame(30, config('auth.passwords.users.expire'));

        $user = $this->staff();
        $broker = Password::broker();
        $token = $broker->createToken($user);

        $this->assertTrue($broker->tokenExists($user, $token));

        $this->travel(31)->minutes();
        $this->assertFalse($broker->tokenExists($user, $token), 'Tautan harus kedaluwarsa setelah 30 menit.');

        $this->travelBack();
        $token = $broker->createToken($user);
        $status = $broker->reset(
            ['email' => $user->email, 'token' => $token, 'password' => 'Password-Baru-Yang-Kuat-1', 'password_confirmation' => 'Password-Baru-Yang-Kuat-1'],
            fn (User $u, string $password) => $u->forceFill(['password' => $password])->save(),
        );
        $this->assertSame(Password::PASSWORD_RESET, $status);
        $this->assertFalse($broker->tokenExists($user->fresh(), $token), 'Tautan hanya sekali pakai.');
    }

    public function test_changing_the_password_notifies_the_owner_and_rotates_the_remember_token(): void
    {
        $user = $this->staff();
        $before = $user->remember_token;

        $user->forceFill(['password' => 'Password-Baru-Yang-Kuat-1'])->save();

        Notification::assertSentTo($user, PasswordChanged::class);
        $this->assertNotSame($before, $user->fresh()->remember_token);
    }
}
