<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Carteira própria: superadmin, comerciante ou admin revenda (sem portal cliente).
 */
final class EnsureOwnFinancialParticipant
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->canOperateOwnFinancialWallet()) {
            abort(403, 'Sem permissão para área financeira desta conta.');
        }

        return $next($request);
    }
}
