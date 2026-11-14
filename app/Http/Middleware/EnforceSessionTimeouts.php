<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batas waktu sesi sesuai docs 06 §1 (SEC-11): idle 30 menit untuk panel admin dan 2 jam untuk panel
 * orang tua, dan batas mutlak 12 jam sejak login. `session.lifetime` Laravel hanya satu angka untuk
 * semua dan tidak punya batas mutlak, jadi sesi yang terus dipakai tidak pernah berakhir.
 * Dipasang di auth middleware kedua panel (juga untuk permintaan Livewire).
 */
class EnforceSessionTimeouts
{
    public const ADMIN_IDLE_MINUTES = 30;

    public const PARENT_IDLE_MINUTES = 120;

    public const ABSOLUTE_HOURS = 12;

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Filament::auth();

        if (! $guard->check() || ! $request->hasSession()) {
            return $next($request);
        }

        $session = $request->session();
        $now = now()->getTimestamp();
        $idleSeconds = (Filament::getCurrentPanel()?->getId() === 'ortu' ? self::PARENT_IDLE_MINUTES : self::ADMIN_IDLE_MINUTES) * 60;

        $loginAt = (int) $session->get('auth.login_at', $now);
        $lastSeen = (int) $session->get('auth.last_seen', $now);

        if ($now - $lastSeen > $idleSeconds || $now - $loginAt > self::ABSOLUTE_HOURS * 3600) {
            $guard->logout();
            $session->invalidate();
            $session->regenerateToken();

            return redirect()->to(Filament::getLoginUrl());
        }

        $session->put('auth.login_at', $loginAt);
        $session->put('auth.last_seen', $now);

        return $next($request);
    }
}
