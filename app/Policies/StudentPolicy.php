<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Siswa: izin Shield + pembatasan data (docs 05 §4). Melihat satu siswa hanya boleh bila
 * siswa itu termasuk `Student::visibleToStaff($user)` (kelas yang diwalikan/diajar, atau anak sendiri).
 */
class StudentPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Student';
    }

    public function view(User $user, Model $record): bool
    {
        return parent::view($user, $record)
            && Student::visibleToStaff($user)->whereKey($record->getKey())->exists();
    }

    public function update(User $user, Model $record): bool
    {
        return parent::update($user, $record)
            && Student::visibleToStaff($user)->whereKey($record->getKey())->exists();
    }

    /** Melihat NIK/KK utuh: izin khusus (tetap butuh konfirmasi identitas di UI). */
    public function viewNik(User $user, Student $student): bool
    {
        return $user->can('ViewNik:Student') && $this->view($user, $student);
    }
}
