<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege un grupo de rutas segun el rol del usuario.
 *
 * Se usa en routes/web.php como middleware('role:admin'). A diferencia de
 * las Policies, que deciden sobre un registro concreto, este middleware
 * corta el acceso a la seccion completa antes de llegar al controlador.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user && $user->isActive(), 403, 'Tu cuenta esta desactivada.');

        abort_unless($user->hasRole(...$roles), 403, 'No tienes permisos para entrar a esta seccion.');

        return $next($request);
    }
}
