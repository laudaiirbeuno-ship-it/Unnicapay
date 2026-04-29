<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Charge;
use App\Services\Finance\PaymentSplitSettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Simula apenas o cálculo de comissões (leitura), sem gravar transação — mesma regra do webhook.
 */
final class SimulateSplitApiController extends Controller
{
    public function __invoke(Request $request, PaymentSplitSettlementService $splits): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->isAdminRevenda() || $user->isComerciante(), 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'merchant_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $merchantId = isset($validated['merchant_user_id'])
            ? (int) $validated['merchant_user_id']
            : (int) $user->id;

        if ($merchantId !== (int) $user->id && ! $user->isSuperAdmin()) {
            abort(403, 'Só pode simular para o próprio comerciante, salvo superadmin.');
        }

        $charge = new Charge([
            'user_id' => $merchantId,
            'amount' => $validated['amount'],
            'client_id' => null,
        ]);

        $rows = $splits->computeSplitRows($charge);

        return response()->json([
            'data' => [
                'amount' => (string) $charge->amount,
                'splits' => $rows,
            ],
        ]);
    }
}
