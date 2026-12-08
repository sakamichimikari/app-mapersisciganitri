<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectUnauthorizedPanelAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();
        $panel = Filament::getCurrentPanel();

        if ($user instanceof FilamentUser && $panel && ! $user->canAccessPanel($panel)) {
            // Bukan helper redirect(): di permintaan Livewire helper itu mengembalikan Redirector (bukan Response) → 500.
            return new RedirectResponse(route('home'));
        }

        return $next($request);
    }
}
