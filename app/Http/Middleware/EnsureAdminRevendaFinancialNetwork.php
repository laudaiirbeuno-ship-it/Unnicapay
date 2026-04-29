<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Visão agregada da rede (somente administrador de revenda).
 */
final class EnsureAdminRevendaFinancialNetwork
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isAdminRevenda()) {
            abort(403, 'Acesso exclusivo do administrador de revenda.');
        }

        return $next($request);
    }
}
