<?php

namespace App\Notifications\Auth;

use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email undangan portal orang tua. Tautan saja tidak cukup untuk aktivasi: ortu juga butuh
 * KODE UNDANGAN dari sekolah dan kode verifikasi ke email (08 C10).
 */
class GuardianInvitationMail extends Notification
{
    public function __construct(
        public string $guardianName,
        public string $token,
        public CarbonInterface $expiresAt,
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
            ->subject("Undangan Portal Orang Tua {$school}")
            ->greeting("Yth. Bapak/Ibu {$this->guardianName},")
            ->line("{$school} mengundang Bapak/Ibu untuk menggunakan Portal Orang Tua. Melalui portal ini Bapak/Ibu dapat melihat kehadiran dan nilai putra-putri, serta mengajukan pembaruan data.")
            ->line('Untuk mengaktifkan akun, siapkan **kode undangan** yang dibagikan oleh wali kelas, lalu tekan tombol di bawah ini.')
            ->action('Aktifkan akun', url('/ortu/aktivasi/'.$this->token))
            ->line('Tautan berlaku sampai '.$this->expiresAt->translatedFormat('l, j F Y').'. Bila tidak merasa terkait dengan sekolah kami, abaikan email ini.')
            ->salutation("Hormat kami,\n{$school}");
    }
}
