<?php

namespace App\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Satu pintu untuk menulis audit log (docs 06 §6). */
class AuditLogger
{
    /** Pengganti nilai field sensitif di audit log (08 C1). */
    public const HIDDEN_VALUE = '(disembunyikan)';

    /** @param  array<string, mixed>|null  $changes */
    public function record(string $action, ?Model $subject = null, ?array $changes = null, ?Model $actor = null): AuditLog
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
        $userAgent = $request?->userAgent();

        return AuditLog::create([
            'actor_id' => ($actor ?? Auth::user())?->getKey(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'changes' => $changes ?: null,
            'ip' => $request?->ip(),
            'user_agent' => $userAgent ? Str::limit($userAgent, 250, '') : null,
            'user_agent_hash' => $userAgent ? hash('sha256', $userAgent) : null,
        ]);
    }
}
