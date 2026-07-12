<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe el acceso a los roles indicados: ->middleware('role:admin,docente').
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $rol = $user?->rol?->nombre;

        if (!$user || !in_array($rol, $roles, true)) {
            return response()->json([
                'message' => 'No tienes permisos para esta acción.',
            ], 403);
        }

        return $next($request);
    }
}
