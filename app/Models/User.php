<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Audit\Auditable;
use App\Auth\TrustedDevices;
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
            }
        });
    }

    public function hasEmailAuthentication(): bool
    {
        return ! ($this->hasRole(Roles::SUPER_ADMIN) && filled($this->getAppAuthenticationSecret()));
    }

    /**
     * Lapis 1 otorisasi (docs 05 §4): siapa boleh masuk panel mana.
     * Staf → `admin`, orang tua → `ortu`. User dengan kedua jenis role boleh keduanya.
     * Panel lain/ tidak dikenal → ditolak.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(Roles::STAFF),
            'ortu' => $this->hasRole(Roles::ORTU),
            default => false,
        };
    }
}
