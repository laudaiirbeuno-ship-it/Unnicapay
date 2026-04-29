<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserHasRole
{
    /**
     * Parâmetros: lista separada por vírgulas, ex.: role:SUPERADMIN ou role:SUPERADMIN,ADMIN_REVENDA
     */
    public function handle(Request $request, Closure $next, string $roles = ''): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        $roleList = array_values(array_filter(array_map('trim', explode(',', $roles))));

        foreach ($roleList as $r) {
            if ($user->hasRole($r)) {
                return $next($request);
            }
        }

        abort(403, 'Sem permissão para esta área.');
    }
}
