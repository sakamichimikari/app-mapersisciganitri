<?php

namespace App\Filament\Auth;

use App\Auth\LoginLockout;
use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Halaman login kedua panel. Menambah kunci akun/IP (docs 06 §2) di atas alur bawaan
 * Filament. Semua kegagalan (password, OTP email, TOTP, kode pemulihan) lewat sini
 * sebagai ValidationException, jadi dihitung di satu tempat.
 */
class Login extends BaseLogin
{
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

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            $lockout->recordFailure($user, $ip);

            throw $exception;
        }

        if ($response !== null && $user !== null) {
            $lockout->recordSuccess($user);
        }

        return $response;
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
