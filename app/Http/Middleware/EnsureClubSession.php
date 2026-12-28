<?php

namespace App\Http\Middleware;

use App\Services\ClubSession;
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
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

        return $response;
    }
}
