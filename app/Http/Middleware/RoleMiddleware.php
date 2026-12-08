<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    /** Usage : ->middleware('role:chef_service,admin') */
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        abort_unless($user && $user->est_actif && $user->aRole(...$roles), 403, 'Accès refusé.');

        return $next($request);
    }
}
