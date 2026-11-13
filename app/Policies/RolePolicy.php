<?php

declare(strict_types=1);

namespace App\Policies;

use App\Support\Roles;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Role');
    }

    public function view(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('View:Role');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Role');
    }

    public function update(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('Update:Role') && $this->mayTouch($authUser, $role);
    }

    public function delete(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('Delete:Role') && $this->mayTouch($authUser, $role);
    }

    /**
     * SEC-20: peran bawaan (terutama `super_admin`, yang memberi akses penuh lewat Gate::before) hanya
     * boleh diubah/dihapus Super Admin. Tanpa ini pemegang `Update:Role` bisa mengganti nama atau
     * menghapus peran Super Admin dan mengacaukan seluruh kontrol akses.
     */
    private function mayTouch(AuthUser $authUser, Role $role): bool
    {
        if (! in_array($role->name, array_keys(Roles::labels()), true)) {
            return true;
        }

        return method_exists($authUser, 'hasRole') && $authUser->hasRole(Roles::SUPER_ADMIN);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Role');
    }

    public function restore(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('Restore:Role');
    }

    public function forceDelete(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('ForceDelete:Role');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Role');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Role');
    }

    public function replicate(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('Replicate:Role');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Role');
    }
}
