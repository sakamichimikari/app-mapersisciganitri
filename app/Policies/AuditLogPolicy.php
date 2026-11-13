<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

/** Audit log hanya bisa dibaca (izin Shield: ViewAny:AuditLog / View:AuditLog). */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:AuditLog');
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $user->can('View:AuditLog');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $auditLog): bool
    {
        return false;
    }
}
