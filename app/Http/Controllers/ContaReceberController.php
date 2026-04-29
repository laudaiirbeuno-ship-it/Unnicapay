<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContaReceberRequest;
use App\Http\Requests\UpdateContaReceberRequest;
use App\Models\Charge;
use App\Models\Client;
use App\Models\ContaReceber;
use App\Services\Analytics\MerchantChartAnalyticsService;
use App\Services\Analytics\MerchantPageExtraKpisService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContaReceberController extends Controller
{
    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;
        $today = now()->startOfDay();

        $base = ContaReceber::query()->where('user_id', $uid);

        $totalAReceber = (clone $base)->where('status', '!=', Charge::STATUS_PAGO)->sum('valor');

        $startMonth = now()->copy()->startOfMonth();
        $endMonth = now()->copy()->endOfMonth();
        $recebidoMes = (clone $base)
            ->where('status', Charge::STATUS_PAGO)
            ->whereNotNull('data_pagamento')
            ->whereBetween('data_pagamento', [$startMonth, $endMonth])
            ->sum('valor');

        $emAberto = (clone $base)
            ->where('status', Charge::STATUS_PENDENTE)
            ->whereDate('data_vencimento', '>=', $today)
            ->sum('valor');

        $vencidas = (clone $base)
            ->where(function ($q) use ($today) {
                $q->where('status', Charge::STATUS_VENCIDO)
                    ->orWhere(function ($q2) use ($today) {
                        $q2->where('status', Charge::STATUS_PENDENTE)
                            ->whereDate('data_vencimento', '<', $today);
                    });
            })
            ->sum('valor');

        $contas = ContaReceber::query()
            ->where('user_id', $uid)
            ->with('client:id,name')
            ->orderByDesc('data_vencimento')
            ->paginate(15)
            ->withQueryString();

        $clientes = Client::query()
            ->where('user_id', $uid)
            ->orderBy('name')
            ->get(['id', 'name']);

        $chartDataStandard = app(MerchantChartAnalyticsService::class)->standardFourCharts($uid);
        $extraKpis = app(MerchantPageExtraKpisService::class)->forPage('contas-receber', $uid);

        return view('contas-receber.index', [
            'totalAReceber' => $totalAReceber,
            'recebidoMes' => $recebidoMes,
            'emAberto' => $emAberto,
            'vencidasValor' => $vencidas,
            'contas' => $contas,
            'clientes' => $clientes,
            'chartDataStandard' => $chartDataStandard,
            'extraKpis' => $extraKpis,
        ]);
    }

    public function store(StoreContaReceberRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if (! empty($data['client_id'])) {
            $this->assertClientOwned($request, (int) $data['client_id']);
        } else {
            $data['client_id'] = null;
        }
        $data['user_id'] = $request->user()->id;
        $data = $this->normalizeDataPagamento($data);

        ContaReceber::query()->create($data);

        return redirect()->route('contas-receber.index')->with('success', 'Conta a receber criada com sucesso.');
    }

    public function update(UpdateContaReceberRequest $request, ContaReceber $contaReceber): RedirectResponse
    {
        abort_unless($contaReceber->user_id === $request->user()->id, 403);
        $data = $request->validated();
        if (! empty($data['client_id'])) {
            $this->assertClientOwned($request, (int) $data['client_id']);
        } else {
            $data['client_id'] = null;
        }
        $data = $this->normalizeDataPagamento($data);

        $contaReceber->update($data);

        return redirect()->route('contas-receber.index')->with('success', 'Conta a receber atualizada com sucesso.');
    }

    public function destroy(Request $request, ContaReceber $contaReceber): RedirectResponse
    {
        abort_unless($contaReceber->user_id === $request->user()->id, 403);
        $contaReceber->delete();

        return redirect()->route('contas-receber.index')->with('success', 'Conta a receber removida com sucesso.');
    }

    public function gerarBoleto(Request $request, ContaReceber $contaReceber): RedirectResponse
    {
        abort_unless($contaReceber->user_id === $request->user()->id, 403);

        return back()->with('success', 'Boleto gerado (demonstração). Integre seu gateway para produção.');
    }

    public function gerarPix(Request $request, ContaReceber $contaReceber): RedirectResponse
    {
        abort_unless($contaReceber->user_id === $request->user()->id, 403);

        return back()->with('success', 'PIX gerado (demonstração). Integre seu gateway para produção.');
    }

    public function marcarPago(Request $request, ContaReceber $contaReceber): RedirectResponse
    {
        abort_unless($contaReceber->user_id === $request->user()->id, 403);

        $contaReceber->update([
            'status' => Charge::STATUS_PAGO,
            'data_pagamento' => $contaReceber->data_pagamento ?? now(),
        ]);

        return back()->with('success', 'Conta marcada como paga.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeDataPagamento(array $data): array
    {
        if (($data['status'] ?? '') !== Charge::STATUS_PAGO) {
            $data['data_pagamento'] = null;
        } elseif (empty($data['data_pagamento'])) {
            $data['data_pagamento'] = now();
        } else {
            $data['data_pagamento'] = Carbon::parse((string) $data['data_pagamento'])->startOfDay();
        }

        return $data;
    }

    private function assertClientOwned(Request $request, int $clientId): void
    {
        abort_unless(
            Client::query()->where('user_id', $request->user()->id)->whereKey($clientId)->exists(),
            403
        );
    }
}
