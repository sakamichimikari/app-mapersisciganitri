<?php

namespace App\Notifications\Auth;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Dikirim LANGSUNG (bukan antrean) ke semua Super Admin saat saklar OTP login diubah (App\Auth\LoginOtp). Tanpa tautan. */
class LoginOtpChanged extends Notification
{
    public function __construct(public bool $enabled, public string $actorName, public string $time) {}

    /** @return array<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $school = config('app.name');
        $state = $this->enabled ? 'DINYALAKAN' : 'DIMATIKAN';

        $mail = (new MailMessage)
            ->subject("Kode verifikasi (OTP) login {$state}: {$school}")
            ->greeting('Halo, '.($notifiable->name ?? 'Super Admin').'.')
            ->line("Kode verifikasi lewat email saat login di {$school} {$state} oleh {$this->actorName} pada {$this->time}.");

        $mail->line($this->enabled
            ? 'Mulai sekarang setiap akun harus memasukkan kode dari email setelah password. Semua sesi lain dikeluarkan dan harus masuk ulang.'
            : 'Mulai sekarang akun cukup memakai password untuk masuk. Data siswa hanya dijaga oleh password, jadi nyalakan kembali sebelum data asli dipakai.');

        return $mail
            ->line('Kalau perubahan ini bukan dari Anda atau rekan Super Admin, segera ganti password dan periksa riwayat aktivitas.')
            ->salutation("Salam,\n{$school}");
    }
}
