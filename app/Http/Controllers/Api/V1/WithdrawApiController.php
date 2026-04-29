<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Finance\RequestWithdrawalAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSaqueRequest;
use Illuminate\Http\JsonResponse;

final class WithdrawApiController extends Controller
{
    public function store(StoreSaqueRequest $request, RequestWithdrawalAction $requestWithdrawal): JsonResponse
    {
        $data = $request->validated();

        try {
            $payload = $requestWithdrawal->execute($request->user(), $data, 'api');
        } catch (\RuntimeException $e) {
            return response()->json(['error' => 'withdrawal', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => $payload,
            'message' => 'Saque registado; valor reservado até liquidação.',
        ], 201);
    }
}
