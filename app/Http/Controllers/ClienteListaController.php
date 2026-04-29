<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\Client;
use App\Services\Analytics\MerchantChartAnalyticsService;
use App\Services\Analytics\MerchantPageExtraKpisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lista somente leitura de clientes do comerciante (sem coluna de ações).
 */
class ClienteListaController extends Controller
{
    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;
        $v = Charge::STATUS_VENCIDO;
        $p = Charge::STATUS_PENDENTE;
        $today = now()->toDateString();

        $total = Client::where('user_id', $uid)->count();
        $novosMes = Client::where('user_id', $uid)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $inadimplentes = Client::query()
            ->where('user_id', $uid)
            ->whereExists(function ($q) use ($uid, $v, $p, $today): void {
                $q->selectRaw('1')
                    ->from('charges')
                    ->whereColumn('charges.client_id', 'clients.id')
                    ->where('charges.user_id', $uid)
                    ->where(function ($q2) use ($v, $p, $today): void {
                        $q2->where('charges.status', $v)
                            ->orWhere(function ($q3) use ($p, $today): void {
                                $q3->where('charges.status', $p)
                                    ->whereDate('charges.due_date', '<', $today);
                            });
                    });
            })
            ->count();

        $ativos = max(0, $total - $inadimplentes);
        $pctAtivosSobreTotal = $total > 0 ? round(100 * $ativos / $total) : 0;
        $pctInadSobreTotal = $total > 0 ? round(100 * $inadimplentes / $total) : 0;

        $clients = Client::query()
            ->where('user_id', $uid)
            ->with(['portalUser.role'])
            ->select('clients.*')
            ->selectRaw(
                '(EXISTS (
                    SELECT 1 FROM charges
                    WHERE charges.client_id = clients.id
                    AND charges.user_id = ?
                    AND (
                        charges.status = ?
                        OR (charges.status = ? AND charges.due_date < ?)
                    )
                )) as is_inadimplente',
                [$uid, $v, $p, $today]
            )
            ->orderByDesc('clients.id')
            ->paginate(15)
            ->withQueryString();

        $chartDataStandard = app(MerchantChartAnalyticsService::class)->standardFourCharts($uid);
        $extraKpis = app(MerchantPageExtraKpisService::class)->forPage('clientes-lista', $uid);

        return view('clientes.lista', [
            'totalClientes' => $total,
            'clientesAtivos' => $ativos,
            'clientesInadimplentes' => $inadimplentes,
            'novosClientesMes' => $novosMes,
            'pctAtivosSobreTotal' => $pctAtivosSobreTotal,
            'pctInadSobreTotal' => $pctInadSobreTotal,
            'clients' => $clients,
            'chartDataStandard' => $chartDataStandard,
            'extraKpis' => $extraKpis,
        ]);
    }
}
