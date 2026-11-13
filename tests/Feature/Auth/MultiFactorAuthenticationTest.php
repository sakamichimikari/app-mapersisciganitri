<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\Auth\EmailOtpCode;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Facades\Filament;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Hasil spike MFA Filament v4 (docs 05 §1a, 06 §2). Test ini mengunci perilaku bawaan
 * yang kita andalkan, supaya upgrade Filament yang mengubahnya langsung ketahuan.
 */
class MultiFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function emailProvider(string $panel): EmailAuthentication
    {
        $provider = collect(Filament::getPanel($panel)->getMultiFactorAuthenticationProviders())
            ->first(fn ($p) => $p instanceof EmailAuthentication);

        $this->assertNotNull($provider, "Panel {$panel} harus punya provider OTP email.");

        return $provider;
    }

    private function sentCode(User $user): string
    {
        $code = null;

        Notification::assertSentTo($user, EmailOtpCode::class, function ($notification) use (&$code) {
            $code = $notification->code;

            return true;
        });

        return $code;
    }

    public function test_new_users_have_email_otp_enabled_by_default(): void
    {
        $user = User::factory()->create()->fresh();

        $this->assertTrue($user->hasEmailAuthentication());
    }

    public function test_both_panels_use_email_otp_with_five_minute_expiry(): void
    {
        $this->assertSame(5, $this->emailProvider('admin')->getCodeExpiryMinutes());
        $this->assertSame(5, $this->emailProvider('ortu')->getCodeExpiryMinutes());
    }

    /**
     * Dulu test ini mengunci "panel ortu TANPA TOTP". Itu justru celah SEC-01: kedua panel berbagi guard
     * dan sesi, dan Super Admin ber-TOTP tidak mendapat OTP email, jadi login lewat /ortu hanya butuh
     * password. Sekarang kedua panel menawarkan TOTP dengan kode pemulihan.
     */
    public function test_both_panels_offer_app_authentication_with_recovery_codes(): void
    {
        foreach (['admin', 'ortu'] as $panel) {
            $app = collect(Filament::getPanel($panel)->getMultiFactorAuthenticationProviders())
                ->first(fn ($p) => $p instanceof AppAuthentication);

            $this->assertNotNull($app, "Panel {$panel} harus punya TOTP.");
            $this->assertTrue($app->isRecoverable(), "Panel {$panel}");
        }
    }

    public function test_email_otp_is_six_digits_and_stored_only_as_a_hash(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $provider = $this->emailProvider('admin');

        $this->assertTrue($provider->sendCode($user));
        $code = $this->sentCode($user);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        // Plaintext code must not appear anywhere in the cache store.
        $store = Cache::store()->getStore();
        $serialized = serialize((fn () => $this->storage)->call($store));
        $this->assertStringNotContainsString('"'.$code.'"', $serialized);
        $this->assertStringContainsString('$2y$', $serialized, 'Kode harus disimpan sebagai hash bcrypt.');
    }

    public function test_email_otp_is_single_use(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $provider = $this->emailProvider('admin');

        $provider->sendCode($user);
        $code = $this->sentCode($user);

        $this->assertFalse($provider->verifyCode($code === '000000' ? '111111' : '000000', $user));
        $this->assertTrue($provider->verifyCode($code, $user));
        $this->assertFalse($provider->verifyCode($code, $user), 'Kode yang sudah dipakai tidak boleh berlaku lagi.');
    }

    public function test_email_otp_expires_after_five_minutes(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $provider = $this->emailProvider('admin');

        $provider->sendCode($user);
        $code = $this->sentCode($user);

        $this->travel(5)->minutes();
        $this->travel(2)->seconds();

        $this->assertFalse($provider->verifyCode($code, $user));
    }

    /**
     * Bawaan Filament: 2 kirim/menit. Aturan sekolah (06 §2, SchoolEmailAuthentication)
     * lebih ketat: jeda 60 detik dan maks 5 kode per jam.
     */
    public function test_resend_has_sixty_second_cooldown_and_hourly_cap(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $provider = $this->emailProvider('admin');

        $this->assertTrue($provider->sendCode($user));
        $this->assertFalse($provider->sendCode($user), 'Kirim ulang < 60 detik harus ditolak.');

        for ($i = 2; $i <= 5; $i++) {
            $this->travel(61)->seconds();
            $this->assertTrue($provider->sendCode($user), "Kode ke-{$i} dalam satu jam masih boleh.");
        }

        $this->travel(61)->seconds();
        $this->assertFalse($provider->sendCode($user), 'Kode ke-6 dalam satu jam harus ditolak.');

        $this->travel(1)->hours();
        $this->assertTrue($provider->sendCode($user), 'Setelah satu jam boleh lagi.');
    }

    public function test_code_is_burned_after_five_wrong_attempts(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $provider = $this->emailProvider('ortu');

        $provider->sendCode($user);
        $code = $this->sentCode($user);
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($provider->verifyCode($wrong, $user));
        }

        $this->assertFalse($provider->verifyCode($code, $user), 'Kode benar pun ditolak setelah 5 kali salah.');
    }

    public function test_users_cannot_turn_email_otp_on_or_off_themselves(): void
    {
        $this->assertSame([], $this->emailProvider('admin')->getActions());
        $this->assertSame([], $this->emailProvider('ortu')->getActions());

        $user = User::factory()->create();
        $user->toggleEmailAuthentication(false);

        $this->assertTrue($user->fresh()->hasEmailAuthentication(), 'Mematikan lewat kolom tidak berpengaruh.');
    }

    /**
     * Bawaan Filament mengirim OTP lewat queue; di shared hosting itu berarti telat sampai
     * 1 menit (cron). Kita pakai notifikasi sendiri yang dikirim langsung (05 §1, 08 C18).
     */
    public function test_email_otp_is_sent_immediately_not_queued(): void
    {
        $this->assertSame(EmailOtpCode::class, $this->emailProvider('admin')->getCodeNotification());
        $this->assertSame(EmailOtpCode::class, $this->emailProvider('ortu')->getCodeNotification());
        $this->assertNotInstanceOf(ShouldQueue::class, new EmailOtpCode('123456', 5));
    }

    public function test_email_otp_mail_contains_code_and_no_links(): void
    {
        $user = User::factory()->make(['name' => 'Ibu Sari']);
        $html = (string) (new EmailOtpCode('482913', 5))->toMail($user)->render();

        $this->assertStringContainsString('482913', $html);
        $this->assertStringContainsString('5 menit', $html);
        $this->assertStringContainsString('Ibu Sari', $html);
        // Tidak boleh ada tombol/tautan ke halaman login atau panel (anti-phishing).
        $this->assertStringNotContainsString('/login', $html);
        $this->assertStringNotContainsString('/admin', $html);
        $this->assertStringNotContainsString('/ortu', $html);
        $this->assertStringNotContainsString('class="button', $html);
    }

    public function test_totp_secret_and_recovery_codes_are_encrypted_at_rest(): void
    {
        $user = User::factory()->create();
        $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $user->saveAppAuthenticationRecoveryCodes(['hashed-code-1', 'hashed-code-2']);

        $raw = DB::table('users')->where('id', $user->id)->first();

        $this->assertNotSame('JBSWY3DPEHPK3PXP', $raw->app_authentication_secret);
        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', $raw->app_authentication_secret);
        $this->assertStringNotContainsString('hashed-code-1', $raw->app_authentication_recovery_codes);
        $this->assertSame('JBSWY3DPEHPK3PXP', $user->fresh()->getAppAuthenticationSecret());
        $this->assertArrayNotHasKey('app_authentication_secret', $user->fresh()->toArray());
    }
}
