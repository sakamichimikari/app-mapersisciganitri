<?php

namespace App\Policies;

use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Penugasan guru mapel dikelola lewat halaman kelas: izinnya mengikuti izin kelas (SEC-19). Tanpa
 * policy ini, siapa pun yang bisa membuka kelas (mis. wali kelas) bisa menambah/menghapus pengajar,
 * dan penugasan menentukan siapa yang melihat nilai dan data siswa kelas itu.
 */
class TeachingAssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('View:Classroom');
    }

    public function view(User $user, TeachingAssignment $assignment): bool
    {
        return $user->can('View:Classroom');
    }

    public function create(User $user): bool
    {
        return $user->can('Update:Classroom');
    }

    public function update(User $user, Model $assignment): bool
    {
        return $user->can('Update:Classroom');
    }

    public function delete(User $user, Model $assignment): bool
    {
        return $user->can('Update:Classroom');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('Update:Classroom');
    }
}
