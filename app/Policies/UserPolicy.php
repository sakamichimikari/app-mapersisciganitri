<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\Eloquent\Model;

/**
 * Menu Pengguna. Default hanya Super Admin (lewat Gate::before). Bila izin `*:User` diberikan ke
 * role lain, akun Super Admin tetap tidak bisa diubah olehnya, dan tidak ada yang menghapus akun
 * (cukup "Cabut akses", supaya riwayat absensi/nilai tetap punya pemilik).
 */
class UserPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'User';
    }

    public function update(User $user, Model $record): bool
    {
        return parent::update($user, $record)
            && ! ($record instanceof User && $record->hasRole(Roles::SUPER_ADMIN) && ! $user->hasRole(Roles::SUPER_ADMIN));
    }

    public function delete(User $user, Model $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
