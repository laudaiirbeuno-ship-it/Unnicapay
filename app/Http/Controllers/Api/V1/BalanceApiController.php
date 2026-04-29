<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WalletBalance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class BalanceApiController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $uid = (int) $request->user()->id;

        $w = WalletBalance::query()->firstOrCreate(
            ['user_id' => $uid],
            ['available_balance' => 0, 'pending_balance' => 0, 'blocked_balance' => 0]
        );

        return response()->json([
            'user_id' => $uid,
            'available_balance' => (string) $w->available_balance,
            'pending_balance' => (string) $w->pending_balance,
            'blocked_balance' => (string) $w->blocked_balance,
        ]);
    }
}
