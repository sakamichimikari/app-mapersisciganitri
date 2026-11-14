<?php

namespace App\Notifications\Auth;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Dikirim setiap kali akun Super Admin berhasil masuk (keputusan user 14 Nov 2026: Super Admin hanya
 * memakai OTP email, jadi pemiliknya harus langsung tahu bila ada yang masuk). Tanpa tautan.
 */
class SuperAdminLoggedIn extends Notification
{
    public function __construct(public string $device, public string $ipPrefix, public string $time, public bool $newDevice) {}

    /** @return array<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $school = config('app.name');

        $mail = (new MailMessage)
            ->subject("Akun Super Admin baru saja dipakai masuk: {$school}")
            ->greeting('Halo, '.($notifiable->name ?? 'Super Admin').'.')
            ->line("Akun Super Admin Anda di {$school} berhasil masuk pada {$this->time}.")
            ->line("Perangkat: {$this->device}. Lokasi jaringan (kasar): {$this->ipPrefix}.");

        if ($this->newDevice) {
            $mail->line('Ini perangkat yang belum pernah dipakai sebelumnya.');
        }

        return $mail
            ->line('Kalau bukan Anda, segera ganti password, lalu periksa riwayat aktivitas dan beri tahu kepala sekolah.')
            ->salutation("Salam,\n{$school}");
    }
}
