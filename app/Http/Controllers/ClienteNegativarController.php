<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSerasaNegativationRequest;
use App\Models\Charge;
use App\Models\Client;
use App\Models\SerasaNegativationRequest;
use App\Services\Analytics\MerchantChartAnalyticsService;
use App\Services\Analytics\MerchantPageExtraKpisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Clientes com fatura em atraso há mais de 15 dias e registo de pedido de negativação (Serasa).
 */
class ClienteNegativarController extends Controller
{
    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;
        $cutoff = now()->subDays(15)->toDateString();
        $p = Charge::STATUS_PENDENTE;
        $v = Charge::STATUS_VENCIDO;
        $today = now()->toDateString();

        $totalClientes = Client::where('user_id', $uid)->count();
        $novosClientesMes = Client::where('user_id', $uid)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $clientesInadimplentes = Client::query()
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

        $clientesAtivos = max(0, $totalClientes - $clientesInadimplentes);
        $pctAtivosSobreTotal = $totalClientes > 0 ? round(100 * $clientesAtivos / $totalClientes) : 0;
        $pctInadSobreTotal = $totalClientes > 0 ? round(100 * $clientesInadimplentes / $totalClientes) : 0;

        $chargeFilter = function ($q) use ($uid, $cutoff, $p, $v): void {
            $q->where('charges.user_id', $uid)
                ->whereIn('charges.status', [$p, $v])
                ->whereDate('charges.due_date', '<', $cutoff);
        };

        $clientsElegiveis = Client::query()
            ->where('user_id', $uid)
            ->whereHas('charges', $chargeFilter)
            ->count();

        $faturasElegiveis = Charge::query()
            ->where('user_id', $uid)
            ->whereIn('status', [$p, $v])
            ->whereDate('due_date', '<', $cutoff)
            ->count();

        $valorTotalElegivel = (float) Charge::query()
            ->where('user_id', $uid)
            ->whereIn('status', [$p, $v])
            ->whereDate('due_date', '<', $cutoff)
            ->sum('amount');

        $pedidosMes = SerasaNegativationRequest::query()
            ->where('user_id', $uid)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $clients = Client::query()
            ->where('user_id', $uid)
            ->whereHas('charges', $chargeFilter)
            ->select('clients.*')
            ->selectSub(
                Charge::query()
                    ->selectRaw('COALESCE(SUM(charges.amount), 0)')
                    ->whereColumn('charges.client_id', 'clients.id')
                    ->where('charges.user_id', $uid)
                    ->whereIn('charges.status', [$p, $v])
                    ->whereDate('charges.due_date', '<', $cutoff),
                'valor_atrasado_15d'
            )
            ->selectSub(
                Charge::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('charges.client_id', 'clients.id')
                    ->where('charges.user_id', $uid)
                    ->whereIn('charges.status', [$p, $v])
                    ->whereDate('charges.due_date', '<', $cutoff),
                'faturas_atrasadas_15d'
            )
            ->selectSub(
                Charge::query()
                    ->selectRaw('MIN(charges.due_date)')
                    ->whereColumn('charges.client_id', 'clients.id')
                    ->where('charges.user_id', $uid)
                    ->whereIn('charges.status', [$p, $v])
                    ->whereDate('charges.due_date', '<', $cutoff),
                'data_vencimento_mais_antiga'
            )
            ->orderByDesc('valor_atrasado_15d')
            ->paginate(15)
            ->withQueryString();

        $chartDataStandard = app(MerchantChartAnalyticsService::class)->standardFourCharts($uid);
        $extraKpis = app(MerchantPageExtraKpisService::class)->forPage('clientes-negativar', $uid);

        return view('clientes.negativar', [
            'totalClientes' => $totalClientes,
            'clientesAtivos' => $clientesAtivos,
            'clientesInadimplentes' => $clientesInadimplentes,
            'novosClientesMes' => $novosClientesMes,
            'pctAtivosSobreTotal' => $pctAtivosSobreTotal,
            'pctInadSobreTotal' => $pctInadSobreTotal,
            'clientsElegiveis' => $clientsElegiveis,
            'faturasElegiveis' => $faturasElegiveis,
            'valorTotalElegivel' => $valorTotalElegivel,
            'pedidosNegativacaoMes' => $pedidosMes,
            'clients' => $clients,
            'cutoffDate' => $cutoff,
            'chartDataStandard' => $chartDataStandard,
            'extraKpis' => $extraKpis,
        ]);
    }

    public function store(StoreSerasaNegativationRequest $request): RedirectResponse
    {
        if (! $request->clientQualifiesForNegativation()) {
            return redirect()
                ->route('clientes.negativar.index')
                ->with('warning', 'Este cliente não possui fatura elegível (em atraso há mais de 15 dias).');
        }

        $client = Client::query()->whereKey($request->integer('client_id'))->firstOrFail();
        $cutoff = now()->subDays(15)->toDateString();
        $p = Charge::STATUS_PENDENTE;
        $v = Charge::STATUS_VENCIDO;

        $snapshotCount = (int) $client->charges()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', [$p, $v])
            ->whereDate('due_date', '<', $cutoff)
            ->count();

        $oldestDue = $client->charges()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', [$p, $v])
            ->whereDate('due_date', '<', $cutoff)
            ->min('due_date');

        SerasaNegativationRequest::create([
            'user_id' => $request->user()->id,
            'client_id' => $client->id,
            'contract_reference' => $request->string('contract_reference')->toString(),
            'debt_amount' => $request->input('debt_amount'),
            'debt_description' => $request->input('debt_description'),
            'snapshot_oldest_due_date' => $oldestDue,
            'snapshot_overdue_invoice_count' => $snapshotCount,
            'status' => SerasaNegativationRequest::STATUS_REGISTRADO,
        ]);

        return redirect()
            ->route('clientes.negativar.index')
            ->with('success', 'Pedido de negativação registado. Encaminhe os dados conforme o fluxo da Serasa.');
    }
}
