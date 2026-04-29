<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDocumentationSubmitted
{
    /**
     * Impede navegação até o comerciante enviar documentação para análise (exceto perfil e logout).
     * Administradores e logins de portal CRM não passam por este fluxo.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->isPortalCliente()) {
            return $next($request);
        }

        if (! $user->mustSubmitMerchantDocumentation()) {
            return $next($request);
        }

        if ($request->routeIs('profile.*') || $request->routeIs('logout')) {
            return $next($request);
        }

        // Para requisições API, retorna JSON em vez de redirecionar para HTML
        if ($request->expectsJson()) {
            return response()->json([
                'error' => true,
                'message' => 'Complete os dados e envie a documentação para análise antes de utilizar o sistema.',
            ], 403);
        }

        return redirect()
            ->route('profile.edit', ['tab' => 'dados'])
            ->with('error', 'Complete os dados e envie a documentação para análise antes de utilizar o sistema.');
    }
}
