<?php

namespace App\Http\Middleware;

use App\Services\ClubSession;
use App\Services\ClubOfflineStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClubSession
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $session = app(ClubSession::class);
        if (! $session->authenticated()) {
            return redirect()->guest(route('login', absolute: false));
        }
        if (! session('club.password_updated') && ! $request->routeIs('club.password', 'club.logout')) {
            return redirect()->to(route('club.password', absolute: false));
        }
        if (app(ClubOfflineStore::class)->offline()
            && $request->isMethod('GET')
            && $request->routeIs('club.events.show', 'club.events.rate', 'club.spaces.common.show',
                'club.spaces.private*', 'club.spaces.available', 'club.reservations.edit', 'club.daypass')) {
            return redirect()->route($request->routeIs('club.events*') ? 'club.events.mine' : 'club.reservations')
                ->with('club_success', 'Esta acción necesita internet. Conéctate para continuar.');
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

        return $response;
    }
}
