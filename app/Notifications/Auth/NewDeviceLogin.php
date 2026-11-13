<?php

namespace App\Notifications\Auth;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email "ada login dari perangkat baru" (docs 06 §6, 08 §4.3). Dikirim langsung, tanpa tautan. */
class NewDeviceLogin extends Notification
{
    public function __construct(
        public string $device,
        public ?string $ipPrefix,
        public string $time,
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
            ->subject("Ada yang masuk ke akun Anda dari perangkat baru: {$school}")
            ->greeting('Halo, '.($notifiable->name ?? 'Bapak/Ibu').'.')
            ->line('Akun Anda baru saja dipakai masuk dari perangkat yang belum pernah dipakai sebelumnya:')
            ->line("**{$this->device}**".($this->ipPrefix ? " · {$this->ipPrefix}" : '')." · {$this->time}")
            ->line('Kalau itu Anda, abaikan email ini.')
            ->line('Kalau bukan Anda, segera ganti password, lalu buka menu "Perangkat & sesi" dan pilih "Keluar dari semua perangkat lain". Beri tahu juga operator sekolah.')
            ->salutation("Salam,\n{$school}");
    }
}
