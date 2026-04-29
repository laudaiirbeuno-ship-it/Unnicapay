<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cobranças, CRM, financeiro e catálogo são da conta de comerciante (ou superadmin).
 * Administrador de revenda gere apenas a rede em «Comerciantes».
 */
final class EnsureTenantComercianteAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Não autorizado.',
                ], 403);
            }
            abort(403);
        }

        if ($user->isSuperAdmin() || $user->isComerciante()) {
            return $next($request);
        }

        if ($user->isAdminRevenda()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Área exclusiva de contas de comerciante. Utilize «Comerciantes» para gerir a sua rede.',
                ], 403);
            }

            return redirect()
                ->route('comerciante.index')
                ->with('warning', 'Como administrador de revenda, utilize «Comerciantes» para gerir a sua rede. O painel de cobranças e CRM é para contas de comerciante.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'error' => true,
                'message' => 'Sem permissão para acessar este recurso.',
            ], 403);
        }
        abort(403);
    }
}
