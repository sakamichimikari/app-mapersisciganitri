<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy dasar untuk konten website: izin Shield "Aksi:Model" (mis. "Update:Post").
 * Super Admin lolos lewat Gate::before. Izin per role diatur di Roles::defaultPermissions()
 * dan bisa diubah dari menu Role.
 */
abstract class ContentPolicy
{
    /** Nama model untuk izin, mis. "Post". */
    abstract protected function subject(): string;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:'.$this->subject());
    }

    public function view(User $user, Model $record): bool
    {
        return $user->can('View:'.$this->subject());
    }

    public function create(User $user): bool
    {
        return $user->can('Create:'.$this->subject());
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can('Update:'.$this->subject());
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->can('Delete:'.$this->subject());
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:'.$this->subject());
    }
}
