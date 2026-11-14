<?php

namespace App\Audit;

use App\Auth\TrustedDevices;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\Auth\NewDeviceLogin;
use App\Notifications\Auth\SuperAdminLoggedIn;
use App\Support\Roles;
use App\Support\UserAgent;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Collection;
use Spatie\Permission\Events\PermissionAttached;
use Spatie\Permission\Events\PermissionDetached;
use Spatie\Permission\Events\RoleAttached;
use Spatie\Permission\Events\RoleDetached;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Event auth & role/izin → audit log (docs 06 §6) + email login dari perangkat baru.
 * Kredensial yang gagal TIDAK dicatat; hanya akun (bila ada) dan IP.
 */
class AuditEventSubscriber
{
    public function __construct(private AuditLogger $audit) {}

    public function onLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $user = $event->user;

        // Titik awal batas mutlak 12 jam dan idle timeout sesi (SEC-11, EnforceSessionTimeouts).
        if (request()->hasSession()) {
            session()->put(['auth.login_at' => now()->getTimestamp(), 'auth.last_seen' => now()->getTimestamp()]);
        }

        $uaHash = request()->userAgent() ? hash('sha256', request()->userAgent()) : null;

        $hasPreviousLogin = AuditLog::where('actor_id', $user->getKey())->where('action', 'auth.login')->exists();
        $knownDevice = $uaHash && AuditLog::where('actor_id', $user->getKey())
            ->where('action', 'auth.login')
            ->where('user_agent_hash', $uaHash)
            ->where('created_at', '>', now()->subDays(180))
            ->exists();

        $this->audit->record('auth.login', $user, null, $user);

        // Super Admin: setiap login berhasil diberitahu ke emailnya (hanya dijaga password + OTP email).
        // Email ini menggantikan peringatan "perangkat baru" supaya tidak ada dua email sekaligus.
        if ($user->hasRole(Roles::SUPER_ADMIN)) {
            rescue(fn () => $user->notify(new SuperAdminLoggedIn(
                device: UserAgent::describe(request()->userAgent()),
                ipPrefix: app(TrustedDevices::class)->ipPrefix((string) request()->ip()),
                time: now()->translatedFormat('l, j F Y H:i'),
                newDevice: $hasPreviousLogin && ! $knownDevice,
            )), report: true);

            return;
        }

        // Login pertama kali tidak perlu diberitahu; berikutnya, perangkat baru → email.
        if ($hasPreviousLogin && ! $knownDevice) {
            $user->notify(new NewDeviceLogin(
                device: UserAgent::describe(request()->userAgent()),
                ipPrefix: app(TrustedDevices::class)->ipPrefix((string) request()->ip()),
                time: now()->translatedFormat('l, j F Y H:i'),
            ));
        }
    }

    public function onLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            $this->audit->record('auth.logout', $event->user, null, $event->user);
        }
    }

    public function onFailed(Failed $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;

        $this->audit->record('auth.login_failed', $user, null, $user);
    }

    public function onRoleAttached(RoleAttached $event): void
    {
        $this->audit->record('role.attached', $event->model, ['role' => $this->names($event->rolesOrIds, Role::class)]);
    }

    public function onRoleDetached(RoleDetached $event): void
    {
        $this->audit->record('role.detached', $event->model, ['role' => $this->names($event->rolesOrIds, Role::class)]);
    }

    public function onPermissionAttached(PermissionAttached $event): void
    {
        $this->audit->record('permission.attached', $event->model, ['izin' => $this->names($event->permissionsOrIds, Permission::class)]);
    }

    public function onPermissionDetached(PermissionDetached $event): void
    {
        $this->audit->record('permission.detached', $event->model, ['izin' => $this->names($event->permissionsOrIds, Permission::class)]);
    }

    /** @return array<string, string> */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Logout::class => 'onLogout',
            Failed::class => 'onFailed',
            RoleAttached::class => 'onRoleAttached',
            RoleDetached::class => 'onRoleDetached',
            PermissionAttached::class => 'onPermissionAttached',
            PermissionDetached::class => 'onPermissionDetached',
        ];
    }

    /** @return list<string> */
    private function names(mixed $items, string $modelClass): array
    {
        $items = $items instanceof Collection ? $items : collect(is_array($items) ? $items : [$items]);

        $ids = $items->map(fn ($item) => is_object($item) ? $item->getKey() : $item)->filter()->all();

        return $modelClass::whereIn('id', $ids)->pluck('name')->sort()->values()->all();
    }
}
