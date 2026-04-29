<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PaymentSplit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SplitApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->isAdminRevenda(), 403);

        $rows = PaymentSplit::query()
            ->where('user_id', $user->id)
            ->with(['sourceUser:id,name', 'transacao.charge:id,amount'])
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(static function (PaymentSplit $p): array {
                return [
                    'id' => $p->id,
                    'amount' => (string) $p->amount,
                    'role' => $p->role,
                    'percentage' => $p->percentage !== null ? (string) $p->percentage : null,
                    'source_user_id' => $p->source_user_id,
                    'created_at' => $p->created_at?->toIso8601String(),
                ];
            });

        return response()->json(['data' => $rows]);
    }
}
