<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloqueia logins de portal do cliente final do painel administrativo (cobranças, CRM, etc.).
 */
final class EnsureMerchantPainelAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->canAccessMerchantPainel()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'error' => true,
                'message' => 'Conta de cliente: sem acesso ao painel administrativo.',
            ], 403);
        }

        return redirect()
            ->route('profile.edit')
            ->with('error', 'Esta conta é de cliente final. Não tem acesso ao painel administrativo.');
    }
}
