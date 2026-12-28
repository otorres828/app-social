<?php

namespace App\Http\Middleware;

use App\Services\ClubOfflineStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ClubConnection
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $offline = app(ClubOfflineStore::class);
        $offline->restoreSession();
        $response = $next($request);
        $offline->persistSession();
        $response->headers->set('X-Club-Connection', $offline->offline() ? 'offline' : $request->attributes->get('club.connection', 'unknown'));

        return $response;
    }
}
