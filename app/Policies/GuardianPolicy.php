<?php

namespace App\Policies;

use App\Models\Guardian;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Orang tua/wali dikelola lewat halaman siswa, jadi izinnya mengikuti izin siswa (SEC-19): melihat butuh
 * `View:Student`, mengubah/menambah/menghapus butuh `Update:Student`. Tanpa policy ini Filament
 * menganggap semua aksi diizinkan bagi siapa pun yang bisa membuka relation manager.
 */
class GuardianPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View:Student');
    }

    public function view(User $user, Guardian $guardian): bool
    {
        return $user->can('View:Student');
    }

    public function create(User $user): bool
    {
        return $user->can('Update:Student');
    }

    public function update(User $user, Model $guardian): bool
    {
        return $user->can('Update:Student');
    }

    public function delete(User $user, Model $guardian): bool
    {
        return $user->can('Update:Student');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('Update:Student');
    }
}
