<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class TrackLastLogin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && (! $user->derniere_connexion_at || $user->derniere_connexion_at->diffInMinutes(now()) > 30)) {
            $user->forceFill(['derniere_connexion_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
