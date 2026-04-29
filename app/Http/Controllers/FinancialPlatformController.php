<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\Saque;
use App\Models\WalletBalance;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Visão global somente leitura — não opera carteiras de terceiros.
 */
final class FinancialPlatformController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $wallets = WalletBalance::query();

        $emProcessamento = Saque::query()
            ->where('status', Saque::STATUS_PROCESSANDO)
            ->with(['user:id,name,email'])
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('financeiro.plataforma', [
            'saldoDisponivelGlobal' => (float) (clone $wallets)->sum('available_balance'),
            'saldoPendenteGlobal' => (float) (clone $wallets)->sum('pending_balance'),
            'saldoBloqueadoGlobal' => (float) (clone $wallets)->sum('blocked_balance'),
            'totalCobrancas' => Charge::query()->count(),
            'totalSaquesPendentesAprovacao' => Saque::query()
                ->where('approval_status', Saque::APPROVAL_PENDENTE)
                ->count(),
            'totalSaquesEmProcessamento' => Saque::query()
                ->where('status', Saque::STATUS_PROCESSANDO)
                ->count(),
            'saquesEmProcessamento' => $emProcessamento,
        ]);
    }
}
