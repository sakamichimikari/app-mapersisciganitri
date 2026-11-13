<?php

namespace App\Notifications\Auth;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Dikirim ke email LAMA saat alamat email akun diganti (SEC-06, docs 08 §4.3). Tanpa tautan
 * (anti-phishing) dan alamat baru hanya tampil tersamar.
 */
class EmailAddressChanged extends Notification
{
    public function __construct(public string $name, public string $maskedNewEmail) {}

    /** @return array<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $school = config('app.name');

        return (new MailMessage)
            ->subject("Alamat email akun Anda diganti: {$school}")
            ->greeting("Halo, {$this->name}.")
            ->line("Alamat email akun Anda di {$school} baru saja diganti menjadi {$this->maskedNewEmail}.")
            ->line('Kode verifikasi masuk berikutnya akan dikirim ke alamat baru, bukan ke email ini.')
            ->line('Kalau Anda tidak meminta perubahan ini, segera hubungi operator sekolah.')
            ->salutation("Salam,\n{$school}");
    }
}
