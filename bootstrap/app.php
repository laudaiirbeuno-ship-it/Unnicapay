<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'documentacao.enviada' => \App\Http\Middleware\EnsureDocumentationSubmitted::class,
            'merchant.painel' => \App\Http\Middleware\EnsureMerchantPainelAccess::class,
            'tenant.comerciante' => \App\Http\Middleware\EnsureTenantComercianteAccess::class,
            'financial.own' => \App\Http\Middleware\EnsureOwnFinancialParticipant::class,
            'superadmin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'finance.network.revenda' => \App\Http\Middleware\EnsureAdminRevendaFinancialNetwork::class,
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
            'permission' => \App\Http\Middleware\EnsureUserHasPermission::class,
            'financial.api.audit' => \App\Http\Middleware\LogFinancialApiRequest::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
