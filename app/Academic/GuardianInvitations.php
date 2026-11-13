<?php

namespace App\Academic;

use App\Models\Guardian;
use App\Models\Invitation;
use App\Notifications\Auth\GuardianInvitationMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Undangan portal orang tua (docs 06 §1 & §5, 08 C10):
 * - satu email = satu akun; wali tanpa email tidak bisa diundang (akses ditunda, 08 §5a);
 * - kode 8 karakter dicetak & dibagikan wali kelas, tautan dikirim lewat email;
 * - email dikirim bertahap maks DAILY_CAP per hari agar kuota tetap tersisa untuk OTP.
 */
class GuardianInvitations
{
    public const DAILY_CAP = 200;

    /** Huruf/angka yang tidak mudah tertukar (tanpa O/0, I/1, L). */
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Buat undangan baru (undangan lama yang belum dipakai dibatalkan).
     *
     * @return array{invitation: Invitation, code: string}|null null bila wali tidak bisa diundang
     */
    public function create(Guardian $guardian, ?int $createdBy = null): ?array
    {
        if (blank($guardian->email) || $guardian->user_id) {
            return null;
        }

        Invitation::where('guardian_id', $guardian->id)->whereIn('status', ['antre', 'terkirim'])->update(['status' => 'dibatalkan']);

        $code = collect(range(1, 8))->map(fn () => self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)])->implode('');

        $invitation = Invitation::create([
            'guardian_id' => $guardian->id,
            'email' => $guardian->email,
            'token_hash' => hash('sha256', Str::random(64)), // diganti saat dikirim (token hanya ada di email)
            'code_hash' => Hash::make($code),
            'status' => 'antre',
            'expires_at' => now()->addDays(Invitation::VALID_DAYS),
            'created_by' => $createdBy,
        ]);

        return ['invitation' => $invitation, 'code' => substr($code, 0, 4).'-'.substr($code, 4)];
    }

    /** Kirim undangan yang masih antre, maksimal sisa kuota hari ini. Dipanggil scheduler. */
    public function sendQueued(): int
    {
        $key = 'invitations:sent:'.today()->toDateString();
        $remaining = max(0, self::DAILY_CAP - (int) Cache::get($key, 0));
        $sent = 0;

        Invitation::where('status', 'antre')->where('expires_at', '>', now())->oldest()->limit($remaining)->get()
            ->each(function (Invitation $invitation) use (&$sent): void {
                $token = Str::random(48);
                $invitation->update(['token_hash' => hash('sha256', $token), 'status' => 'terkirim', 'sent_at' => now()]);

                Notification::route('mail', $invitation->email)
                    ->notify(new GuardianInvitationMail($invitation->guardian->name, $token, $invitation->expires_at));
                $sent++;
            });

        Cache::put($key, (int) Cache::get($key, 0) + $sent, now()->endOfDay());

        return $sent;
    }

    public static function normalizeCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    public function findByToken(string $token): ?Invitation
    {
        return Invitation::where('token_hash', hash('sha256', $token))->first();
    }
}
