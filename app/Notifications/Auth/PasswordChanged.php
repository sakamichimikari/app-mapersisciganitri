<?php

namespace App\Notifications\Auth;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Dikirim ke pemilik akun saat password diganti (docs 08 §4.3). Tanpa tautan (anti-phishing). */
class PasswordChanged extends Notification
{
    public function __construct(public string $name) {}

    /** @return array<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $school = config('app.name');

        return (new MailMessage)
            ->subject("Password akun Anda diganti: {$school}")
            ->greeting("Halo, {$this->name}.")
            ->line("Password akun Anda di {$school} baru saja diganti. Semua perangkat lain keluar dan harus masuk lagi.")
            ->line('Kalau Anda tidak melakukannya, segera hubungi operator sekolah.')
            ->salutation("Salam,\n{$school}");
    }
}
