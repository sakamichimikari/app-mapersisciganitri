<?php

namespace App\Filament\Account;

use App\Auth\Mfa\SchoolEmailAuthentication;
use App\Auth\SudoMode;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/**
 * Halaman "Konfirmasi identitas" untuk sudo mode (docs 06 §3): password + kode verifikasi
 * (TOTP bila user memakainya, selain itu OTP email). Berhasil → aktif 10 menit lalu
 * kembali ke halaman asal.
 */
class ConfirmIdentity extends Page
{
    protected static ?string $slug = 'konfirmasi-identitas';

    protected static ?string $title = 'Konfirmasi identitas';

    protected static bool $shouldRegisterNavigation = false;

    public const MAX_ATTEMPTS = 5;

    /** @var array<string, mixed> */
    public ?array $data = [];

    #[Url(as: 'back')]
    #[Locked]
    public ?string $back = null;

    public function mount(): void
    {
        if ($this->usesEmailCode()) {
            $this->emailProvider()?->sendCode($this->user());
        }

        $this->form->fill();
    }

    public function getSubheading(): ?string
    {
        return match (true) {
            $this->usesAppAuthentication() => 'Anda akan melakukan perubahan penting. Masukkan password dan kode dari aplikasi authenticator.',
            $this->usesEmailCode() => 'Anda akan melakukan perubahan penting. Masukkan password dan kode yang baru kami kirim ke '.$this->maskedEmail().'.',
            default => 'Anda akan melakukan perubahan penting. Masukkan password Anda sekali lagi.',
        };
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->revealable()
                    ->required()
                    ->autocomplete('current-password'),
                OneTimeCodeInput::make('code')
                    ->label($this->usesAppAuthentication() ? 'Kode dari aplikasi authenticator' : 'Kode dari email')
                    ->visible(fn (): bool => $this->needsCode())
                    ->required()
                    ->belowContent(! $this->usesEmailCode() ? null : Action::make('resend')
                        ->label('Kirim ulang kode')
                        ->link()
                        ->action(function (): void {
                            $sent = $this->emailProvider()?->sendCode($this->user());

                            Notification::make()
                                ->title($sent ? 'Kode baru sudah dikirim' : 'Tunggu sebentar sebelum meminta kode baru')
                                ->{$sent ? 'success' : 'warning'}()
                                ->send();
                        })),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('confirm')
                ->footer([
                    Actions::make([
                        Action::make('confirm')->label('Konfirmasi')->submit('confirm'),
                    ]),
                ]),
        ]);
    }

    public function confirm(): void
    {
        $user = $this->user();
        $limiterKey = 'school:sudo:attempts:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($limiterKey) / 60);

            Notification::make()
                ->title('Terlalu banyak percobaan')
                ->body("Coba lagi sekitar {$minutes} menit lagi.")
                ->danger()
                ->send();

            return;
        }

        $data = $this->form->getState();

        if (! Hash::check($data['password'], $user->password) || ! $this->codeIsValid((string) ($data['code'] ?? ''), $user)) {
            RateLimiter::hit($limiterKey, 600);

            throw ValidationException::withMessages($this->needsCode()
                ? ['data.code' => 'Password atau kode tidak cocok. Periksa lagi, lalu coba sekali lagi.']
                : ['data.password' => 'Password tidak cocok. Periksa lagi, lalu coba sekali lagi.']);
        }

        RateLimiter::clear($limiterKey);
        app(SudoMode::class)->confirm($user);

        Notification::make()
            ->title('Terima kasih, identitas Anda sudah dikonfirmasi')
            ->body('Selama '.SudoMode::MINUTES.' menit ke depan Anda tidak perlu mengonfirmasi lagi.')
            ->success()
            ->send();

        $this->redirect($this->safeBackUrl());
    }

    private function codeIsValid(string $code, User $user): bool
    {
        if ($this->usesAppAuthentication()) {
            $provider = collect(Filament::getMultiFactorAuthenticationProviders())
                ->first(fn ($p) => $p instanceof AppAuthentication);

            return $provider instanceof AppAuthentication
                && $provider->verifyCode($code, $user->getAppAuthenticationSecret(), shouldPreventCodeReuse: true);
        }

        if ($this->usesEmailCode()) {
            return (bool) $this->emailProvider()?->verifyCode($code, $user);
        }

        // OTP login dimatikan Super Admin (App\Auth\LoginOtp) dan user tidak memakai TOTP: cukup password,
        // sama seperti saat login. Rate limit di confirm() tetap berlaku.
        return true;
    }

    private function needsCode(): bool
    {
        return $this->usesAppAuthentication() || $this->usesEmailCode();
    }

    private function usesEmailCode(): bool
    {
        // Dari saklar langsung (bukan dari ada/tidaknya provider), supaya panel yang salah konfigurasi
        // gagal tertutup: kode diminta, verifikasi tanpa provider selalu false.
        return ! $this->usesAppAuthentication() && $this->user()->hasEmailAuthentication();
    }

    private function usesAppAuthentication(): bool
    {
        // Hanya bila provider TOTP benar-benar aktif untuk user ini: Super Admin memakai OTP email saja
        // walau masih punya secret TOTP lama (SchoolAppAuthentication::isEnabled).
        return filled($this->user()->getAppAuthenticationSecret())
            && collect(Filament::getMultiFactorAuthenticationProviders())
                ->contains(fn ($p) => $p instanceof AppAuthentication && $p->isEnabled($this->user()));
    }

    private function emailProvider(): ?SchoolEmailAuthentication
    {
        return collect(Filament::getMultiFactorAuthenticationProviders())
            ->first(fn ($p) => $p instanceof SchoolEmailAuthentication);
    }

    /** Hanya kembali ke halaman di panel yang sama (mencegah open redirect). */
    private function safeBackUrl(): string
    {
        $panelUrl = Filament::getCurrentPanel()->getUrl();
        $panelPath = '/'.trim(Filament::getCurrentPanel()->getPath(), '/');
        $back = (string) $this->back;
        $parts = parse_url($back);

        $sameHost = ! isset($parts['host']) || $parts['host'] === request()->getHost();
        $path = $parts['path'] ?? '';

        if ($back === '' || ! $sameHost || ! str_starts_with($path, $panelPath) || str_contains($path, 'konfirmasi-identitas')) {
            return $panelUrl;
        }

        return $path.(isset($parts['query']) ? '?'.$parts['query'] : '');
    }

    private function maskedEmail(): string
    {
        [$name, $domain] = array_pad(explode('@', (string) $this->user()->email, 2), 2, '');

        return mb_substr($name, 0, 2).str_repeat('•', max(1, mb_strlen($name) - 2)).'@'.$domain;
    }

    private function user(): User
    {
        /** @var User */
        return Filament::auth()->user();
    }
}
