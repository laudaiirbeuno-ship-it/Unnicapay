<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Agregados da rede do administrador de revenda — sem saldo global da plataforma.
 */
final class FinancialNetworkController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isAdminRevenda(), 403);

        $revendaId = (int) $request->user()->id;

        $merchantIds = User::query()
            ->where('admin_revenda_user_id', $revendaId)
            ->pluck('id');

        $faturamento = Charge::query()
            ->whereIn('user_id', $merchantIds)
            ->where('status', Charge::STATUS_PAGO)
            ->sum('amount');

        $cobrancasCount = Charge::query()
            ->whereIn('user_id', $merchantIds)
            ->count();

        return view('financeiro.rede', [
            'comerciantesCount' => $merchantIds->count(),
            'faturamentoPagoAgregado' => (float) $faturamento,
            'cobrancasCount' => $cobrancasCount,
        ]);
    }
}
