<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Audit\Auditable;
use App\Auth\TrustedDevices;
use App\Notifications\Auth\EmailAddressChanged;
use App\Notifications\Auth\PasswordChanged;
use App\Support\Roles;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\Email\Concerns\InteractsWithEmailAuthentication;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasEmailAuthentication
{
    use Auditable;

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /** Tidak dicatat di audit log (rahasia MFA sudah tersembunyi lewat $hidden). */
    protected array $auditExclude = ['has_email_authentication'];

    // MFA bawaan Filament v4: OTP email (semua user) + TOTP & kode pemulihan (wajib Super Admin).
    // Secret TOTP dan kode pemulihan otomatis di-cast `encrypted` dan disembunyikan dari serialisasi.
    use InteractsWithAppAuthentication;
    use InteractsWithAppAuthenticationRecovery;
    use InteractsWithEmailAuthentication;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'locked_until' => 'datetime',
        ];
    }

    /**
     * OTP email wajib untuk semua user dan tidak bisa dimatikan sendiri (docs 06 §2),
     * kecuali Super Admin yang sudah memasang TOTP: ia WAJIB memakai TOTP, jadi OTP email
     * tidak ditawarkan lagi (mencegah "turun" ke faktor yang lebih lemah).
     * Kolom `has_email_authentication` sengaja diabaikan.
     */
    /** @return HasMany<TrustedDevice, $this> */
    public function trustedDevices(): HasMany
    {
        return $this->hasMany(TrustedDevice::class);
    }

    /**
     * Ganti password (dari profil atau reset) → semua perangkat yang diingat dicabut
     * (docs 06 §2). Sesi lain sudah otomatis keluar lewat middleware AuthenticateSession.
     */
    protected static function booted(): void
    {
        static::updated(function (User $user): void {
            if ($user->wasChanged('password')) {
                app(TrustedDevices::class)->revokeAll($user);
                $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

                // Beri tahu pemilik (tanpa tautan). Kegagalan kirim email dilaporkan, tidak menggagalkan
                // penggantian password.
                rescue(fn () => $user->notify(new PasswordChanged((string) $user->name)), report: true);
            }

            // Email diganti (SEC-06): kode OTP berikutnya ke alamat baru, jadi pemilik lama diberi tahu
            // (tanpa tautan) dan perangkat tepercaya dicabut supaya faktor lama tidak ikut berlaku.
            // Di event `updated` nilai asli (sebelum disimpan) masih tersedia lewat getOriginal().
            if ($user->wasChanged('email')) {
                $old = (string) $user->getOriginal('email');
                app(TrustedDevices::class)->revokeAll($user);

                if (filled($old)) {
                    rescue(fn () => Notification::route('mail', $old)->notify(new EmailAddressChanged((string) $user->name, self::maskEmail((string) $user->email))), report: true);
                }
            }

            // Akun dinonaktifkan (SEC-44): putuskan semua cara masuk yang masih hidup. Sesi lama juga
            // ditolak oleh canAccessPanel() di tiap request, tetapi baris sesi dan perangkat tepercaya
            // dibersihkan supaya tidak ada yang tersisa bila akun diaktifkan lagi.
            if ($user->wasChanged('status') && ! $user->isActive()) {
                app(TrustedDevices::class)->revokeAll($user);

                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
                }

                $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
            }
        });
    }

    /** `budi.santoso@contoh.id` → `b***@contoh.id` (alamat baru tidak ditampilkan utuh di email ke alamat lama). */
    public static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return ($local === '' ? '' : mb_substr($local, 0, 1)).'***@'.$domain;
    }

    /** Status akun yang dipakai kode (kolom `users.status`). `status` sengaja tidak mass-assignable. */
    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public function isActive(): bool
    {
        return ($this->status ?? self::STATUS_ACTIVE) === self::STATUS_ACTIVE;
    }

    public function suspend(): void
    {
        $this->forceFill(['status' => self::STATUS_SUSPENDED])->save();
    }

    public function activate(): void
    {
        $this->forceFill(['status' => self::STATUS_ACTIVE])->save();
    }

    public function hasEmailAuthentication(): bool
    {
        // Selalu true: OTP email adalah faktor kedua semua akun, termasuk Super Admin (keputusan user
        // 14 Nov 2026). Dulu Super Admin ber-TOTP tidak mendapat OTP email; itu sumber celah SEC-01
        // (login via /ortu tanpa faktor kedua), jadi tidak ada lagi akun yang "turun" ke nol faktor.
        return true;
    }

    /**
     * Lapis 1 otorisasi (docs 05 §4): siapa boleh masuk panel mana.
     * Staf → `admin`, orang tua → `ortu`. User dengan kedua jenis role boleh keduanya.
     * Panel lain/ tidak dikenal → ditolak.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // Akun nonaktif ditolak di semua panel, juga untuk sesi yang masih hidup (SEC-44).
        if (! $this->isActive()) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(Roles::STAFF),
            'ortu' => $this->hasRole(Roles::ORTU),
            default => false,
        };
    }
}
