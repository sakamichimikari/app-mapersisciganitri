<?php

namespace App\Notifications\Auth;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

/**
 * Email kode OTP login. Pengganti notifikasi bawaan Filament
 * (`VerifyEmailAuthentication`), yang dikirim lewat queue.
 *
 * Sengaja TIDAK `ShouldQueue`: di shared hosting queue baru diproses cron tiap menit,
 * jadi OTP harus dikirim langsung (docs 05 §1, 08 C18). Email tidak memuat tautan login
 * supaya user terbiasa tidak mengklik link di email "OTP" (anti-phishing, 08 C18).
 */
class EmailOtpCode extends Notification
{
    public function __construct(
        #[SensitiveParameter]
        public string $code,
        public int $codeExpiryMinutes,
    ) {}

    /** @return array<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $school = config('app.name');

        return (new MailMessage)
            ->subject("Kode masuk {$school}")
            ->greeting('Halo, '.($notifiable->name ?? 'Bapak/Ibu').'.')
            ->line('Gunakan kode berikut untuk masuk:')
            ->line("**{$this->code}**")
            ->line("Kode ini berlaku {$this->codeExpiryMinutes} menit dan hanya bisa dipakai sekali. Jangan berikan kode ini kepada siapa pun, termasuk yang mengaku dari sekolah.")
            ->line('Kalau Anda tidak sedang mencoba masuk, abaikan email ini dan segera ganti password Anda.')
            ->salutation("Salam,\n{$school}");
    }
}
