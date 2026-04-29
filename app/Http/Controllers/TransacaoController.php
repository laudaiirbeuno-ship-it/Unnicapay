<?php

namespace App\Http\Controllers;

use App\Models\Transacao;
use App\Services\Analytics\MerchantChartAnalyticsService;
use App\Services\Analytics\MerchantPageExtraKpisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransacaoController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->canOperateOwnFinancialWallet(), 403);

        $uid = (int) $request->user()->id;
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        $baseMes = Transacao::query()
            ->where('user_id', $uid)
            ->whereBetween('ocorrido_em', [$start, $end]);

        $entradasMes = (clone $baseMes)
            ->where('tipo', Transacao::TIPO_ENTRADA)
            ->where('status', Transacao::STATUS_CONCLUIDA)
            ->sum('valor');

        $saidasMes = (clone $baseMes)
            ->where('tipo', Transacao::TIPO_SAIDA)
            ->where('status', Transacao::STATUS_CONCLUIDA)
            ->sum('valor');

        $liquidoMes = (float) $entradasMes - (float) $saidasMes;

        $pendentes = Transacao::query()
            ->where('user_id', $uid)
            ->where('status', Transacao::STATUS_PENDENTE)
            ->count();

        $transacoes = Transacao::query()
            ->where('user_id', $uid)
            ->with([
                'saque:id,status',
                'charge:id,clientbase_payment_uuid',
            ])
            ->orderByDesc('ocorrido_em')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $chartDataStandard = app(MerchantChartAnalyticsService::class)->standardFourCharts($uid);
        $extraKpis = app(MerchantPageExtraKpisService::class)->forPage('transacoes', $uid);

        return view('transacoes.index', [
            'entradasMes' => $entradasMes,
            'saidasMes' => $saidasMes,
            'liquidoMes' => $liquidoMes,
            'pendentes' => $pendentes,
            'transacoes' => $transacoes,
            'chartDataStandard' => $chartDataStandard,
            'extraKpis' => $extraKpis,
        ]);
    }
}
