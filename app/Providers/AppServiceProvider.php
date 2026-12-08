<?php

namespace App\Providers;

use App\Audit\AuditEventSubscriber;
use App\Audit\AuditLogger;
use App\Filament\Auth\HomeLogoutResponse;
use App\Models\SchoolProfile;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LogoutResponseContract::class, HomeLogoutResponse::class);
    }

    public function boot(): void
    {
        // Paksa skema HTTPS jika diakses melalui Cloudflare Tunnel atau proksi SSL.
        if (request()->server('HTTP_X_FORWARDED_PROTO') === 'https' || str_contains((string) request()->header('host'), 'trycloudflare.com')) {
            URL::forceScheme('https');
        }

        // Aturan password (docs 06 §1): min 10 karakter; di produksi juga dicek terhadap daftar
        // password bocor (layanan HIBP, k-anonymity). Tidak di lokal/test agar tidak butuh internet.
        Password::defaults(fn () => app()->isProduction()
            ? Password::min(10)->uncompromised()
            : Password::min(10));

        // SEC-37: di produksi `migrate:fresh`, `migrate:rollback`, `db:wipe` dan sejenisnya ditolak.
        // Migrasi `down()` di proyek ini menghapus tabel (mis. secret TOTP), jadi salah ketik = data hilang.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // SEC-08: backup tanpa password = zip tidak terenkripsi (spatie tidak memberi error), padahal
        // isinya dump seluruh data anak + foto KK. Di produksi `backup:run` ditolak sampai password diisi.
        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            if ($event->command === 'backup:run'
                && app()->isProduction()
                && blank(config('backup.backup.password'))) {
                throw new RuntimeException('BACKUP_ARCHIVE_PASSWORD kosong: backup tidak dijalankan karena tidak akan terenkripsi (docs 06 §4).');
            }
        });

        // Profil sekolah & pengumuman penting tersedia di semua view website publik.
        View::composer(['components.site.*', 'site.*'], function ($view): void {
            $view->with('school', SchoolProfile::current());
        });

        // Audit log: event login/role/izin (docs 06 §6).
        Event::subscribe(AuditEventSubscriber::class);

        // Role milik spatie tidak bisa memakai trait Auditable, jadi dicatat lewat event model.
        Role::created(fn (Role $role) => app(AuditLogger::class)->record('created', $role, ['name' => $role->name]));
        Role::updated(fn (Role $role) => app(AuditLogger::class)->record('updated', $role, collect($role->getChanges())->except('updated_at')->all() ?: null));
        Role::deleted(fn (Role $role) => app(AuditLogger::class)->record('deleted', $role, ['name' => $role->name]));
    }
}
