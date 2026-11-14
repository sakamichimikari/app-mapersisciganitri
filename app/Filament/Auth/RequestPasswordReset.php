<?php

namespace App\Filament\Auth;

use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Timebox;
use SensitiveParameter;

/**
 * Minta tautan atur ulang password (docs 06 §2, SEC-13/SEC-C17). Bawaan Filament membocorkan apakah
 * sebuah email terdaftar: email tak dikenal mendapat pesan "tidak ditemukan", dan email terdaftar yang
 * diminta lagi dalam 60 detik mendapat pesan "tunggu dulu". Di sini jawabannya SELALU sama, dan
 * waktu respons dibuat rata lewat Timebox, supaya halaman ini tidak bisa dipakai menebak email akun.
 */
class RequestPasswordReset extends BaseRequestPasswordReset
{
    #[Exposed]
    public function request(): void
    {
        try {
            $this->rateLimit(2);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return;
        }

        $data = $this->form->getState();

        app(Timebox::class)->call(function () use ($data): void {
            // Status broker (tidak ditemukan / dibatasi / terkirim) sengaja diabaikan.
            Password::broker(Filament::getAuthPasswordBroker())->sendResetLink(
                $this->getCredentialsFromFormData($data),
                function (CanResetPassword $user, #[SensitiveParameter] string $token): void {
                    // Akun nonaktif atau tanpa akses panel ini tidak diberi tautan (diam-diam).
                    if (($user instanceof FilamentUser) && ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
                        return;
                    }

                    $notification = app(ResetPasswordNotification::class, ['token' => $token]);
                    $notification->url = Filament::getResetPasswordUrl($token, $user);

                    $user->notify($notification);
                },
            );
        }, microseconds: 400000);

        Notification::make()
            ->title('Permintaan diterima')
            ->body('Kalau email itu terdaftar, tautan untuk mengatur ulang password akan dikirim dalam beberapa menit. Periksa juga folder spam. Tautan berlaku 30 menit dan hanya bisa dipakai sekali.')
            ->success()
            ->send();

        $this->form->fill();
    }
}
