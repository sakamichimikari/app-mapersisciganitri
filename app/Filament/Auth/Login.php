<?php

namespace App\Filament\Auth;

use App\Auth\LoginLockout;
use App\Auth\Mfa\TrustedDeviceAwareChallenge;
use App\Auth\TrustedDevices;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Hidden;
use Filament\Models\Contracts\FilamentUser;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Halaman login kedua panel, di atas alur bawaan Filament (docs 06 §2, 05 §1a):
 * - kunci akun/IP: semua kegagalan (password, OTP email, TOTP, kode pemulihan) muncul
 *   sebagai ValidationException, jadi dihitung di satu tempat;
 * - "Ingat perangkat ini": tantangan MFA dilewati di perangkat yang diingat.
 */
class Login extends BaseLogin
{
    #[Unexposed]
    public function mount(): void
    {
        $user = Filament::auth()->user();

        if ($user instanceof FilamentUser && ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            redirect()->route('home');

            return;
        }

        parent::mount();
    }

    public function getTitle(): string|Htmlable
    {
        return $this->getAudienceLabel();
    }

    #[Unexposed]
    public function getHeading(): string|Htmlable|null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return parent::getHeading();
        }

        return $this->getAudienceLabel();
    }

    public function authenticate(): ?LoginResponse
    {
        $lockout = app(LoginLockout::class);
        $ip = (string) request()->ip();

        if ($lockout->isIpBlocked($ip)) {
            $this->notifyLocked($lockout->minutesUntilIpUnblocked($ip));

            return null;
        }

        $email = $this->data['email'] ?? null;
        $user = is_string($email) ? User::where('email', $email)->first() : null;

        if ($lockout->isUserLocked($user)) {
            $this->notifyLocked($lockout->minutesUntilUnlocked($user));

            return null;
        }

        // Email yang tidak terdaftar "terkunci" dengan pesan yang sama (SEC-13), supaya pesan itu tidak
        // membocorkan email mana yang punya akun.
        if ($user === null && is_string($email) && $lockout->isUnknownEmailLocked($email)) {
            $this->notifyLocked($lockout->minutesUntilUnknownEmailUnlocked($email));

            return null;
        }

        // Benar hanya jika panggilan ini adalah pengiriman kode MFA (bukan langkah password).
        $isAnsweringChallenge = filled($this->userUndertakingMultiFactorAuthentication);
        $rememberDevice = (bool) Arr::get($this->data, 'multiFactor.rememberDevice', false);

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            $lockout->recordFailure($user, $ip, is_string($email) ? $email : null);

            throw $exception;
        }

        if ($response !== null && $user !== null) {
            $lockout->recordSuccess($user);

            if ($isAnsweringChallenge && $rememberDevice) {
                app(TrustedDevices::class)->trust($user, request());
            }
        }

        return $response;
    }

    /**
     * "Ingat saya" bawaan Laravel membuat cookie recaller berumur 400 hari yang melewati MFA, idle
     * timeout, dan kebijakan perangkat tepercaya (SEC-04). Komponennya diganti field tersembunyi
     * yang tidak pernah mengirim nilai, jadi `remember` selalu false.
     */
    protected function getRememberFormComponent(): Component
    {
        return Hidden::make('remember')->default(false)->dehydrated(false);
    }

    /**
     * @return array<Action|\Filament\Actions\ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            ...parent::getFormActions(),
            $this->getHomeAction(),
        ];
    }

    /**
     * @return array<Action|\Filament\Actions\ActionGroup>
     */
    protected function getMultiFactorChallengeFormActions(): array
    {
        return [
            ...parent::getMultiFactorChallengeFormActions(),
            $this->getHomeAction(),
        ];
    }

    protected function getMultiFactorChallenge(): MultiFactorChallenge
    {
        return TrustedDeviceAwareChallenge::make();
    }

    #[Unexposed]
    public function defaultMultiFactorChallengeForm(Schema $schema): Schema
    {
        return $schema
            ->components(function (): array {
                $user = $this->getUserUndertakingMultiFactorAuthentication();

                if (! $user) {
                    return [];
                }

                $components = [
                    ...Arr::wrap($this->getMultiFactorProviderFormComponent()),
                    ...$this->getMultiFactorChallenge()->getChallengeFormComponents($user),
                ];

                $days = $user instanceof User ? app(TrustedDevices::class)->durationDaysFor($user) : 0;

                if ($days > 0) {
                    $components[] = Checkbox::make('rememberDevice')
                        ->label("Ingat perangkat ini selama {$days} hari")
                        ->helperText('Jangan dicentang di komputer bersama, seperti di lab atau warnet.');
                }

                return $components;
            })
            ->statePath('data.multiFactor');
    }

    private function getAudienceLabel(): string
    {
        return Filament::getCurrentPanel()?->getId() === 'ortu'
            ? 'Orang Tua'
            : 'Admin, Guru/Staff';
    }

    private function getHomeAction(): Action
    {
        return Action::make('home')
            ->label('Kembali ke beranda')
            ->url(route('home'))
            ->color('gray');
    }

    private function notifyLocked(int $minutes): void
    {
        Notification::make()
            ->title('Terlalu banyak percobaan masuk')
            ->body("Untuk keamanan, coba lagi sekitar {$minutes} menit lagi. Kalau lupa password, hubungi operator sekolah.")
            ->danger()
            ->persistent()
            ->send();
    }
}
