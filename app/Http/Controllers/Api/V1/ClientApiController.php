<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Clients\CreateMerchantCrmClientAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClienteRequest;
use Illuminate\Http\JsonResponse;

/**
 * Clientes CRM do comerciante — criação alinhada com o painel; integração ClientBase obrigatória quando JWT MASTER + path estão configurados (sem cliente órfão local em falha de API).
 */
final class ClientApiController extends Controller
{
    public function store(StoreClienteRequest $request, CreateMerchantCrmClientAction $action): JsonResponse
    {
        $data = $request->validated();

        $result = $action->execute($request->user(), $data, abortOnRemoteSyncFailure: true);

        $c = $result['client'];

        return response()->json([
            'data' => [
                'id' => $c->id,
                'name' => $c->name,
                'email' => $c->email,
                'phone' => $c->phone,
                'clientbase_uuid' => $c->clientbase_uuid,
                'portal_user_id' => $c->portal_user_id,
            ],
        ], 201);
    }
}
