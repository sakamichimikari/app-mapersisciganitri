<?php

namespace App\Filament\Resources\Users\Pages;

use App\Audit\AuditLogger;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;

/**
 * Simpan peran staf dari form Pengguna. Hanya role yang boleh diberikan (UserResource::assignableRoles)
 * yang diubah; role lain (mis. `ortu`) tidak tersentuh. Peran sendiri tidak bisa diubah.
 */
trait SyncsStaffRoles
{
    /** @var list<string> */
    protected array $pendingRoles = [];

    /** @param  array<string, mixed>  $data */
    protected function pullRoles(array $data): array
    {
        $allowed = array_keys(UserResource::assignableRoles());
        $requested = array_values(array_intersect((array) ($data['role_names'] ?? []), $allowed));

        if ($requested === []) {
            throw ValidationException::withMessages(['data.role_names' => 'Pilih minimal satu peran.']);
        }

        $this->pendingRoles = $requested;
        unset($data['role_names']);

        return $data;
    }

    protected function syncStaffRoles(User $user): void
    {
        if ($user->is(Filament::auth()->user())) {
            return; // tidak bisa mengubah peran sendiri (cegah terkunci di luar / naik hak)
        }

        $allowed = array_keys(UserResource::assignableRoles());
        $current = $user->roles->pluck('name')->intersect($allowed)->values()->all();

        $add = array_values(array_diff($this->pendingRoles, $current));
        $remove = array_values(array_diff($current, $this->pendingRoles));

        foreach ($remove as $role) {
            $user->removeRole($role);
        }

        if ($add) {
            $user->assignRole($add);
        }

        if ($add || $remove) {
            app(AuditLogger::class)->record('user.roles_changed', $user, ['ditambah' => $add, 'dicabut' => $remove]);
        }
    }
}
