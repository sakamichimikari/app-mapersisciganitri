<?php

namespace App\Notifications\Auth;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Dikirim langsung (tanpa queue) saat akun dikunci sementara. Tanpa tautan (anti-phishing). */
class AccountLocked extends Notification
{
    public function __construct(public int $minutes) {}

    /** @return array<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $school = config('app.name');

        return (new MailMessage)
            ->subject("Akun Anda dikunci sementara: {$school}")
            ->greeting('Halo, '.($notifiable->name ?? 'Bapak/Ibu').'.')
            ->line("Ada beberapa kali percobaan masuk yang gagal ke akun Anda, jadi akun dikunci selama {$this->minutes} menit untuk keamanan.")
            ->line('Kalau itu Anda (misalnya salah ketik password atau kode), tunggu sebentar lalu coba lagi.')
            ->line('Kalau bukan Anda, segera ganti password setelah akun terbuka dan beri tahu operator sekolah.')
            ->salutation("Salam,\n{$school}");
    }
}
