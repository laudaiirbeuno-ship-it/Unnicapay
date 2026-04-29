<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Charges\CreateMerchantChargeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChargeRequest;
use Illuminate\Http\JsonResponse;

final class ChargeApiController extends Controller
{
    public function store(StoreChargeRequest $request, CreateMerchantChargeAction $action): JsonResponse
    {
        $data = $request->validated();
        unset($data['sync_clientbase'], $data['return_to']);

        $charge = $action->execute($request->user(), $data);

        return response()->json([
            'data' => [
                'id' => $charge->id,
                'amount' => $charge->amount,
                'status' => $charge->status,
                'clientbase_product_link_uuid' => $charge->clientbase_product_link_uuid,
            ],
        ], 201);
    }
}
