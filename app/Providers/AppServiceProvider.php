<?php

namespace App\Providers;

use App\Audit\AuditEventSubscriber;
use App\Audit\AuditLogger;
use App\Models\SchoolProfile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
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
