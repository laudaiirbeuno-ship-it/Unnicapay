<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateInadimplenciaRequest;
use App\Models\Charge;
use App\Models\Client;
use App\Models\Inadimplencia;
use App\Services\Analytics\MerchantChartAnalyticsService;
use App\Services\Analytics\MerchantPageExtraKpisService;
use App\Services\ChargeInadimplenciaAggregator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InadimplenciaController extends Controller
{
    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;

        ChargeInadimplenciaAggregator::syncForUser($uid);

        $base = Inadimplencia::query()->where('user_id', $uid);

        $totalInadimplentes = (clone $base)->count();
        $valorTotalAtraso = (float) (clone $base)->sum('valor_em_atraso');
        $avgDias = (clone $base)->avg('dias_em_atraso');
        $tempoMedioAtraso = $avgDias !== null ? round((float) $avgDias) : 0;

        $clientIdsDevedores = (clone $base)->pluck('client_id')->unique()->values();
        $recuperacaoMes = $clientIdsDevedores->isEmpty()
            ? 0.0
            : (float) Charge::query()
                ->where('user_id', $uid)
                ->where('status', Charge::STATUS_PAGO)
                ->whereYear('paid_at', now()->year)
                ->whereMonth('paid_at', now()->month)
                ->whereIn('client_id', $clientIdsDevedores)
                ->sum('amount');

        $inadimplencias = Inadimplencia::query()
            ->where('user_id', $uid)
            ->with('client:id,name')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $clientes = Client::query()
            ->where('user_id', $uid)
            ->orderBy('name')
            ->get(['id', 'name']);

        $totalClientes = Client::where('user_id', $uid)->count();
        $pctDoTotalClientes = $totalClientes > 0
            ? round(100 * $totalInadimplentes / $totalClientes)
            : 0;

        $chartDataStandard = app(MerchantChartAnalyticsService::class)->standardFourCharts($uid);
        $extraKpis = app(MerchantPageExtraKpisService::class)->forPage('inadimplencias', $uid);

        return view('inadimplencia.index', [
            'totalInadimplentes' => $totalInadimplentes,
            'valorTotalAtraso' => $valorTotalAtraso,
            'tempoMedioAtraso' => $tempoMedioAtraso,
            'recuperacaoMes' => $recuperacaoMes,
            'pctInadimplentesSobreClientes' => $pctDoTotalClientes,
            'inadimplencias' => $inadimplencias,
            'clientes' => $clientes,
            'chartDataStandard' => $chartDataStandard,
            'extraKpis' => $extraKpis,
        ]);
    }

    public function update(UpdateInadimplenciaRequest $request, Inadimplencia $inadimplencia): RedirectResponse
    {
        abort_unless($inadimplencia->user_id === $request->user()->id, 403);
        if ($inadimplencia->is_auto_generated) {
            return redirect()
                ->route('inadimplencias.index')
                ->with('error', 'Registos gerados pelas cobranças em atraso não podem ser editados.');
        }
        $inadimplencia->update($request->validated());

        return redirect()->route('inadimplencias.index')->with('success', 'Registro atualizado com sucesso.');
    }

    public function destroy(Request $request, Inadimplencia $inadimplencia): RedirectResponse
    {
        abort_unless($inadimplencia->user_id === $request->user()->id, 403);
        if ($inadimplencia->is_auto_generated) {
            return redirect()
                ->route('inadimplencias.index')
                ->with('error', 'Registos gerados pelas cobranças em atraso não podem ser excluídos.');
        }
        $inadimplencia->delete();

        return redirect()->route('inadimplencias.index')->with('success', 'Registro removido com sucesso.');
    }

    public function cobrancaAutomatica(Request $request, Inadimplencia $inadimplencia): RedirectResponse
    {
        $this->assertOwned($request, $inadimplencia);

        return back()->with('success', 'Cobrança automática agendada (demonstração). Conecte seu provedor para envio real.');
    }

    public function whatsapp(Request $request, Inadimplencia $inadimplencia): RedirectResponse
    {
        $this->assertOwned($request, $inadimplencia);

        return back()->with('success', 'Mensagem WhatsApp enfileirada (demonstração).');
    }

    public function email(Request $request, Inadimplencia $inadimplencia): RedirectResponse
    {
        $this->assertOwned($request, $inadimplencia);

        return back()->with('success', 'E-mail de cobrança enviado (demonstração).');
    }

    public function negativado(Request $request, Inadimplencia $inadimplencia): RedirectResponse
    {
        $this->assertOwned($request, $inadimplencia);
        $inadimplencia->update(['status' => Inadimplencia::STATUS_NEGATIVADO]);

        return back()->with('success', 'Cliente marcado como negativado.');
    }

    private function assertOwned(Request $request, Inadimplencia $inadimplencia): void
    {
        abort_unless($inadimplencia->user_id === $request->user()->id, 403);
    }
}
