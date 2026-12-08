<?php

namespace App\Support;

use App\Audit\AuditLogger;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Cookie;
use Throwable;

/**
 * Mode perawatan website publik (keputusan user 8 Des 2026):
 * - dinyalakan/dimatikan dari panel admin (menu Sistem > Mode perawatan web);
 * - selama menyala, pengunjung melihat halaman "sedang diperbarui" yang tetap memuat info SPMB;
 * - staf yang boleh masuk panel admin bisa melihat website seperti biasa lewat tombol "Pratinjau web".
 *
 * Halaman publik tidak memakai sesi (StatelessPublicPages), jadi izin pratinjau dibawa oleh cookie
 * terenkripsi berumur pendek berisi id staf + batas waktu, yang dicek ulang ke database tiap request.
 * Panel admin, portal orang tua, dan /spmb (pengalihan ke web SPMB) tidak terpengaruh.
 */
class WebsiteMaintenance
{
    public const KEY = 'website_maintenance';

    public const COOKIE = 'pratinjau_web';

    public const PREVIEW_MINUTES = 120;

    public const DEFAULT_MESSAGE = 'Website madrasah sedang diperbarui agar informasinya lebih lengkap. Silakan kembali beberapa saat lagi. Informasi penerimaan murid baru tetap dapat diakses melalui web SPMB.';

    /** Role yang boleh menyalakan/mematikan mode perawatan. */
    public const MANAGER_ROLES = [Roles::SUPER_ADMIN, Roles::ADMIN_KONTEN];

    /** @return array{active: bool, message: string, until: ?string} */
    public function state(): array
    {
        $value = null;

        try {
            $value = Setting::where('key', self::KEY)->value('value');
        } catch (Throwable $e) {
            // Tabel belum ada (sebelum migrate) = website tampil normal. Error lain dilaporkan, tapi
            // website tetap tampil: mode ini bukan kontrol keamanan, gagal terbuka tidak membocorkan apa pun.
            if (Schema::hasTable('settings')) {
                report($e);
            }
        }

        $value = is_array($value) ? $value : [];

        return [
            'active' => ($value['active'] ?? false) === true,
            'message' => filled($value['message'] ?? null) ? (string) $value['message'] : self::DEFAULT_MESSAGE,
            'until' => filled($value['until'] ?? null) ? (string) $value['until'] : null,
        ];
    }

    public function active(): bool
    {
        return $this->state()['active'];
    }

    public function lastChange(): ?Setting
    {
        try {
            return Setting::with('updater')->where('key', self::KEY)->first();
        } catch (Throwable) {
            return null;
        }
    }

    public function set(bool $active, ?string $message, ?string $until, ?User $actor): void
    {
        $message = filled($message) ? trim((string) $message) : null;
        $until = filled($until) ? trim((string) $until) : null;

        Setting::updateOrCreate(
            ['key' => self::KEY],
            ['value' => ['active' => $active, 'message' => $message, 'until' => $until], 'updated_by' => $actor?->getKey()],
        );

        app(AuditLogger::class)->record(
            $active ? 'website.maintenance_on' : 'website.maintenance_off',
            null,
            ['pesan' => $message, 'perkiraan_selesai' => $until],
            $actor,
        );
    }

    public static function canManage(?User $user): bool
    {
        return $user instanceof User && $user->isActive() && $user->hasAnyRole(self::MANAGER_ROLES);
    }

    public static function canPreview(?User $user): bool
    {
        return $user instanceof User && $user->isActive() && $user->hasAnyRole(Roles::STAFF);
    }

    public function previewCookie(User $user): Cookie
    {
        $expires = now()->addMinutes(self::PREVIEW_MINUTES);

        return cookie(
            self::COOKIE,
            Crypt::encryptString($user->getKey().'|'.$expires->getTimestamp()),
            self::PREVIEW_MINUTES,
            null,
            null,
            null,
            true,
            false,
            'lax',
        );
    }

    public function forgetPreviewCookie(): Cookie
    {
        return cookie()->forget(self::COOKIE);
    }

    /** Staf pemilik cookie pratinjau yang masih sah, atau null. */
    public function previewer(Request $request): ?User
    {
        $raw = $request->cookies->get(self::COOKIE);

        if (! is_string($raw) || $raw === '') {
            return null;
        }

        try {
            [$id, $expires] = explode('|', Crypt::decryptString($raw), 2) + [null, null];
        } catch (Throwable) {
            return null;
        }

        if (! ctype_digit((string) $id) || ! ctype_digit((string) $expires) || (int) $expires < now()->getTimestamp()) {
            return null;
        }

        $user = User::find((int) $id);

        return self::canPreview($user) ? $user : null;
    }
}
