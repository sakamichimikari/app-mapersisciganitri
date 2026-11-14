<?php

namespace App\Filament\Ortu\Pages;

use App\Academic\GuardianInvitations;
use App\Audit\AuditLogger;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\Auth\EmailOtpCode;
use App\Support\Roles;
use Filament\Pages\SimplePage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Aktivasi akun portal orang tua (docs 06 §1, 08 C10):
 * kode undangan dari sekolah → kode verifikasi ke email → buat password.
 * Bila email sudah dipakai akun lain (mis. guru yang juga wali), role ortu ditambahkan ke akun itu.
 */
class ActivateAccount extends SimplePage
{
    protected string $view = 'filament.ortu.pages.activate-account';

    #[Locked]
    public string $token = '';

    #[Locked]
    public string $step = 'code';

    public string $code = '';

    public string $otp = '';

    public string $password = '';

    public string $password_confirmation = '';

    #[Locked]
    public bool $existingAccount = false;

    public function mount(string $token): void
    {
        $this->token = $token;
    }

    public function getTitle(): string
    {
        return 'Aktivasi Portal Orang Tua';
    }

    public function invitation(): ?Invitation
    {
        $invitation = app(GuardianInvitations::class)->findByToken($this->token);

        return $invitation?->isUsable() ? $invitation : null;
    }

    public function maskedEmail(): string
    {
        [$name, $domain] = array_pad(explode('@', (string) $this->invitation()?->email, 2), 2, '');

        return mb_substr($name, 0, 2).str_repeat('•', max(1, mb_strlen($name) - 2)).'@'.$domain;
    }

    public function checkCode(): void
    {
        $this->resetErrorBag();
        $invitation = $this->invitation() ?? abort(404);

        if (! Hash::check(GuardianInvitations::normalizeCode($this->code), $invitation->code_hash)) {
            $invitation->increment('failed_attempts');

            throw ValidationException::withMessages(['code' => $invitation->fresh()->isUsable()
                ? 'Kode undangan tidak cocok. Periksa kembali kode dari wali kelas.'
                : 'Terlalu banyak percobaan. Mintalah undangan baru kepada wali kelas.']);
        }

        $this->step = 'otp';
        $this->sendOtp();
    }

    public function sendOtp(): void
    {
        $invitation = $this->invitation() ?? abort(404);

        // SEC-45: method publik Livewire bisa dipanggil langsung dari browser. Tanpa guard ini siapa pun
        // yang memegang tautan undangan bisa memicu email OTP ke wali tanpa lebih dulu memasukkan kode undangan.
        abort_unless($this->step === 'otp', 403);

        $limiter = 'activation-otp-send:'.$invitation->id;
        $hourly = 'activation-otp-hourly:'.$invitation->id;

        if (RateLimiter::tooManyAttempts($limiter, 1)) {
            $this->addError('otp', 'Kode baru bisa diminta lagi dalam '.RateLimiter::availableIn($limiter).' detik.');

            return;
        }

        if (RateLimiter::tooManyAttempts($hourly, 5)) {
            $this->addError('otp', 'Terlalu banyak permintaan kode. Coba lagi dalam satu jam, atau minta undangan baru kepada wali kelas.');

            return;
        }

        RateLimiter::hit($limiter, 60);
        RateLimiter::hit($hourly, 3600);
        Cache::forget($this->otpKey($invitation).':attempts');
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->otpKey($invitation), ['hash' => Hash::make($otp), 'attempts' => 0], now()->addMinutes(5));

        Notification::route('mail', $invitation->email)->notify(new EmailOtpCode($otp, 5));
    }

    public function checkOtp(): void
    {
        $this->resetErrorBag();
        $invitation = $this->invitation() ?? abort(404);
        abort_unless($this->step === 'otp', 403);

        $state = Cache::get($this->otpKey($invitation));

        // SEC-12/45: percobaan dihitung ATOMIK sebelum kode diperiksa (permintaan paralel tidak bisa lolos
        // dari batas 5 per kode), dan total kegagalan per undangan dibatasi 15 per hari walau kode diminta ulang.
        $attemptsKey = $this->otpKey($invitation).':attempts';
        Cache::add($attemptsKey, 0, now()->addMinutes(5));
        $attempts = (int) Cache::increment($attemptsKey);
        $dailyKey = 'activation-otp-fail:'.$invitation->id;

        if (RateLimiter::tooManyAttempts($dailyKey, 15)) {
            throw ValidationException::withMessages(['otp' => 'Terlalu banyak percobaan. Mintalah undangan baru kepada wali kelas.']);
        }

        if (! $state || $attempts > 5 || ! Hash::check(preg_replace('/\D/', '', $this->otp), $state['hash'])) {
            RateLimiter::hit($dailyKey, 86400);

            throw ValidationException::withMessages(['otp' => 'Kode verifikasi salah atau sudah kedaluwarsa. Tekan "Kirim ulang kode" bila perlu.']);
        }

        Cache::forget($this->otpKey($invitation));
        Cache::forget($attemptsKey);
        $existing = User::where('email', $invitation->email)->first();

        if ($existing) {
            $this->existingAccount = true;
            $this->finish($invitation, $existing);

            return;
        }

        $this->step = 'password';
    }

    public function createAccount(): void
    {
        $this->resetErrorBag();
        $invitation = $this->invitation() ?? abort(404);
        abort_unless($this->step === 'password', 403);

        $this->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [], ['password' => 'password']);

        $user = User::create([
            'name' => $invitation->guardian->name,
            'email' => $invitation->email,
            'password' => $this->password,
            'email_verified_at' => now(),
        ]);

        $this->finish($invitation, $user);
    }

    private function finish(Invitation $invitation, User $user): void
    {
        DB::transaction(function () use ($invitation, $user): void {
            $user->assignRole(Roles::ORTU);
            $invitation->guardian->update(['user_id' => $user->id]);
            $invitation->update(['status' => 'diterima', 'accepted_at' => now()]);
        });

        app(AuditLogger::class)->record('guardian.activated', $invitation->guardian, null, $user);
        $this->reset(['password', 'password_confirmation', 'code', 'otp']);
        $this->step = 'done';
    }

    private function otpKey(Invitation $invitation): string
    {
        return 'activation-otp:'.$invitation->id;
    }
}
