<?php

use App\Http\Controllers\Api\ClientBaseWebhookController;
use App\Http\Controllers\Api\V1\BankAccountApiController;
use App\Http\Controllers\Api\V1\BalanceApiController;
use App\Http\Controllers\Api\V1\ChargeApiController;
use App\Http\Controllers\Api\V1\PaymentGatewayInfoController;
use App\Http\Controllers\Api\V1\SimulateSplitApiController;
use App\Http\Controllers\Api\V1\SplitApiController;
use App\Http\Controllers\Api\V1\ClientApiController;
use App\Http\Controllers\Api\V1\WithdrawApiController;
use App\Http\Controllers\Api\WhatsappNotificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::match(['post', 'put'], '/webhooks/clientbase', ClientBaseWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.clientbase');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/whatsapp/send', [WhatsappNotificationController::class, 'send'])
        ->name('api.whatsapp.send');
});

/*
| API financeira v1 — sem fallback local; falha da integração remota → 503 (ver FinancialServiceUnavailableException).
*/
Route::prefix('v1')
    ->middleware(['financial.api.audit', 'throttle:api'])
    ->group(function (): void {
        Route::post('/payments', PaymentGatewayInfoController::class)->name('api.v1.payments.info');

        Route::middleware(['auth:sanctum,web'])->group(function (): void {
            Route::get('/splits', [SplitApiController::class, 'index'])->name('api.v1.splits.index');
            Route::post('/financial/simulate-split', SimulateSplitApiController::class)->name('api.v1.financial.simulate-split');

            // Bank accounts e bancos (profile integration)
            Route::get('/bancos', [BankAccountApiController::class, 'getBanks'])->name('api.v1.bancos.index');
            Route::get('/contas_bancarias', [BankAccountApiController::class, 'index'])->name('api.v1.bank-accounts.index');
            Route::post('/contas_bancarias', [BankAccountApiController::class, 'store'])->name('api.v1.bank-accounts.store');
            Route::delete('/contas_bancarias/{uuid}', [BankAccountApiController::class, 'destroy'])->name('api.v1.bank-accounts.destroy');

            Route::middleware(['merchant.painel', 'documentacao.enviada', 'tenant.comerciante'])->group(function (): void {
                Route::post('/charges', [ChargeApiController::class, 'store'])->name('api.v1.charges.store');
                Route::post('/clients', [ClientApiController::class, 'store'])->name('api.v1.clients.store');
            });

            Route::middleware('financial.own')->group(function (): void {
                Route::get('/balance', [BalanceApiController::class, 'show'])->name('api.v1.balance.show');
                Route::post('/withdraw', [WithdrawApiController::class, 'store'])->name('api.v1.withdraw.store');
            });
        });
    });
