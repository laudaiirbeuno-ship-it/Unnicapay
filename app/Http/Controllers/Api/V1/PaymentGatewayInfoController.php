<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Pagamentos são liquidados pela API ClientBase (checkout / webhooks), não por POST local.
 */
final class PaymentGatewayInfoController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'error' => 'payments_via_clientbase_only',
            'message' => 'Liquidações ocorrem exclusivamente na API ClientBase. Utilize o link de cobrança gerado ou aguarde o webhook de pagamento.',
            'webhook_url' => url('/api/webhooks/clientbase'),
        ], 422);
    }
}
