<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRelatorioRequest;
use App\Http\Requests\UpdateRelatorioRequest;
use App\Models\Charge;
use App\Models\Client;
use App\Models\Relatorio;
use App\Services\Analytics\MerchantChartAnalyticsService;
use App\Services\Relatorios\RelatorioSnapshotBuilder;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RelatorioController extends Controller
{
    public function __construct(
        private readonly RelatorioSnapshotBuilder $snapshotBuilder,
    ) {}

    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;
        $v = Charge::STATUS_VENCIDO;
        $p = Charge::STATUS_PENDENTE;
        $today = now()->toDateString();

        $totalClientes = Client::where('user_id', $uid)->count();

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

        $clientesAtivos = max(0, $totalClientes - $inadimplentes);
        $taxaInadimplenciaPct = $totalClientes > 0 ? round(100 * $inadimplentes / $totalClientes, 1) : 0.0;

        $receitaMensal = (float) Charge::query()
            ->where('user_id', $uid)
            ->where('status', Charge::STATUS_PAGO)
            ->whereYear('paid_at', now()->year)
            ->whereMonth('paid_at', now()->month)
            ->sum('amount');

        $cobrancasPagasMes = Charge::query()
            ->where('user_id', $uid)
            ->where('status', Charge::STATUS_PAGO)
            ->whereYear('paid_at', now()->year)
            ->whereMonth('paid_at', now()->month)
            ->count();

        $ticketMedio = $cobrancasPagasMes > 0 ? round($receitaMensal / $cobrancasPagasMes, 2) : 0.0;

        $relatorios = Relatorio::query()
            ->where('user_id', $uid)
            ->with('client:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $pctAtivosSobreTotal = $totalClientes > 0 ? round(100 * $clientesAtivos / $totalClientes) : 0;

        $totalRelatoriosGerados = Relatorio::where('user_id', $uid)->count();
        $relatoriosEmitidosMes = Relatorio::query()
            ->where('user_id', $uid)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
        $valorTotalReceitaRelatoriosMes = (float) Relatorio::query()
            ->where('user_id', $uid)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('receita_total');
        $cobrancasAnalisadasMes = (int) Relatorio::query()
            ->where('user_id', $uid)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total_cobrancas');

        $ultimoRelatorio = Relatorio::query()
            ->where('user_id', $uid)
            ->orderByDesc('id')
            ->first();

        $clients = Client::query()
            ->where('user_id', $uid)
            ->orderBy('name')
            ->get(['id', 'name', 'document']);

        $relatoriosChartData = app(MerchantChartAnalyticsService::class)->relatoriosSixCharts($uid);

        return view('relatorios.index', [
            'receitaMensal' => $receitaMensal,
            'clientesAtivos' => $clientesAtivos,
            'taxaInadimplenciaPct' => $taxaInadimplenciaPct,
            'ticketMedio' => $ticketMedio,
            'pctAtivosSobreTotal' => $pctAtivosSobreTotal,
            'relatorios' => $relatorios,
            'clients' => $clients,
            'tiposRelatorio' => Relatorio::codigosTipoComLabel(),
            'escoposRelatorio' => Relatorio::escoposComLabel(),
            'totalRelatoriosGerados' => $totalRelatoriosGerados,
            'relatoriosEmitidosMes' => $relatoriosEmitidosMes,
            'valorTotalReceitaRelatoriosMes' => $valorTotalReceitaRelatoriosMes,
            'cobrancasAnalisadasMes' => $cobrancasAnalisadasMes,
            'ultimoRelatorio' => $ultimoRelatorio,
            'relatoriosChartData' => $relatoriosChartData,
        ]);
    }

    public function store(StoreRelatorioRequest $request): RedirectResponse
    {
        $snapshot = $this->snapshotBuilder->build(
            $request->user(),
            $request->string('codigo_tipo')->toString(),
            $request->string('escopo')->toString(),
            $request->filled('client_id') ? $request->integer('client_id') : null,
            $request->groupClientIdsNormalized(),
            Carbon::parse($request->string('periodo_inicio')->toString()),
            Carbon::parse($request->string('periodo_fim')->toString()),
        );

        $snapshot['user_id'] = $request->user()->id;

        Relatorio::query()->create($snapshot);

        return redirect()->route('relatorios.index')->with('success', 'Relatório gerado e registado com sucesso.');
    }

    public function update(UpdateRelatorioRequest $request, Relatorio $relatorio): RedirectResponse
    {
        abort_unless($relatorio->user_id === $request->user()->id, 403);

        $snapshot = $this->snapshotBuilder->build(
            $request->user(),
            $request->string('codigo_tipo')->toString(),
            $request->string('escopo')->toString(),
            $request->filled('client_id') ? $request->integer('client_id') : null,
            $request->groupClientIdsNormalized(),
            Carbon::parse($request->string('periodo_inicio')->toString()),
            Carbon::parse($request->string('periodo_fim')->toString()),
        );

        $relatorio->update($snapshot);

        return redirect()->route('relatorios.index')->with('success', 'Relatório atualizado e métricas recalculadas.');
    }

    public function destroy(Request $request, Relatorio $relatorio): RedirectResponse
    {
        abort_unless($relatorio->user_id === $request->user()->id, 403);
        $relatorio->delete();

        return redirect()->route('relatorios.index')->with('success', 'Relatório removido com sucesso.');
    }
}
