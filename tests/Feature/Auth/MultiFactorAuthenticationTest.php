<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Auth\MultiFactor\Email\Notifications\VerifyEmailAuthentication;
use Filament\Facades\Filament;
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

        Notification::assertSentTo($user, VerifyEmailAuthentication::class, function ($notification) use (&$code) {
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

    public function test_only_admin_panel_offers_app_authentication_with_recovery_codes(): void
    {
        $adminApp = collect(Filament::getPanel('admin')->getMultiFactorAuthenticationProviders())
            ->first(fn ($p) => $p instanceof AppAuthentication);
        $ortuApp = collect(Filament::getPanel('ortu')->getMultiFactorAuthenticationProviders())
            ->first(fn ($p) => $p instanceof AppAuthentication);

        $this->assertNotNull($adminApp);
        $this->assertTrue($adminApp->isRecoverable());
        $this->assertNull($ortuApp);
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
     * Bawaan Filament: maks 2 pengiriman per menit per user. Target kita (06 §2) lebih
     * ketat: jeda 60 detik dan maks 5 per jam. Itu dibangun di lapisan kustom (Fase 1 langkah 6).
     */
    public function test_builtin_resend_throttle_allows_two_sends_per_minute(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $provider = $this->emailProvider('admin');

        $this->assertTrue($provider->sendCode($user));
        $this->assertTrue($provider->sendCode($user));
        $this->assertFalse($provider->sendCode($user));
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
