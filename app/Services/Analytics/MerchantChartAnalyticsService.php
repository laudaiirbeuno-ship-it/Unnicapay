<?php

namespace App\Services\Analytics;

use App\Models\Charge;
use App\Models\Client;
use App\Models\ContaPagar;
use App\Models\Relatorio;
use App\Models\Transacao;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class MerchantChartAnalyticsService
{
    /**
     * Quatro gráficos padrão (receita 12m, inadimplência 12m, formas de pagamento, fluxo 7d).
     *
     * @return array{revenueMonthly: array{labels: list<string>, values: list<float>}, delinquencyMonthly: array{labels: list<string>, values: list<int>}, paymentMethods: array{labels: list<string>, values: list<float>}, cashflowWeek: array{labels: list<string>, entradas: list<float>, saidas: list<float>}}
     */
    public function standardFourCharts(int $userId): array
    {
        return [
            'revenueMonthly' => $this->revenueLast12Months($userId),
            'delinquencyMonthly' => $this->delinquentChargesByMonthLast12($userId),
            'paymentMethods' => $this->paymentMethodBreakdown($userId),
            'cashflowWeek' => $this->cashflowLast7Days($userId),
        ];
    }

    /**
     * Seis gráficos para a central de relatórios (sem alterar cards).
     *
     * @return array<string, mixed>
     */
    public function relatoriosSixCharts(int $userId): array
    {
        $reportsByMonth = $this->reportsCountByMonthLast6($userId);
        $receitaReportsByMonth = $this->reportsReceitaSumByMonthLast6($userId);
        $byTipo = $this->reportsCountByCodigoTipo($userId);
        $byEscopo = $this->reportsCountByEscopo($userId);
        $cobrancasInReports = $this->reportsTotalCobrancasByMonthLast6($userId);
        $valorAbertoReports = $this->reportsValorAbertoByMonthLast6($userId);

        return [
            'reportsByMonth' => $reportsByMonth,
            'receitaReportsByMonth' => $receitaReportsByMonth,
            'byTipo' => $byTipo,
            'byEscopo' => $byEscopo,
            'cobrancasInReports' => $cobrancasInReports,
            'valorAbertoReports' => $valorAbertoReports,
        ];
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    private function revenueLast12Months(int $userId): array
    {
        $labels = [];
        $values = [];
        for ($i = 11; $i >= 0; $i--) {
            $d = now()->copy()->subMonths($i)->startOfMonth();
            $labels[] = $d->translatedFormat('M/y');
            $sum = (float) Charge::query()
                ->where('user_id', $userId)
                ->where('status', Charge::STATUS_PAGO)
                ->whereYear('paid_at', $d->year)
                ->whereMonth('paid_at', $d->month)
                ->sum('amount');
            $values[] = round($sum, 2);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Cobranças vencidas ou pendentes em atraso, agrupadas pelo mês de vencimento (últimos 12 meses).
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    private function delinquentChargesByMonthLast12(int $userId): array
    {
        $labels = [];
        $values = [];
        $today = now()->toDateString();
        for ($i = 11; $i >= 0; $i--) {
            $d = now()->copy()->subMonths($i);
            $labels[] = $d->translatedFormat('M/y');
            $start = $d->copy()->startOfMonth()->toDateString();
            $end = $d->copy()->endOfMonth()->toDateString();
            $count = (int) Charge::query()
                ->where('user_id', $userId)
                ->where(function ($q) use ($today): void {
                    $q->where('status', Charge::STATUS_VENCIDO)
                        ->orWhere(function ($q2) use ($today): void {
                            $q2->where('status', Charge::STATUS_PENDENTE)
                                ->whereDate('due_date', '<', $today);
                        });
                })
                ->whereBetween('due_date', [$start, $end])
                ->count();
            $values[] = $count;
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    private function paymentMethodBreakdown(int $userId): array
    {
        $rows = Charge::query()
            ->where('user_id', $userId)
            ->where('status', Charge::STATUS_PAGO)
            ->where('paid_at', '>=', now()->subYear()->startOfDay())
            ->selectRaw('COALESCE(NULLIF(TRIM(payment_method), ""), "Outros") as pm')
            ->selectRaw('SUM(amount) as total')
            ->groupBy('pm')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $labels = [];
        $values = [];
        foreach ($rows as $row) {
            $labels[] = (string) $row->pm;
            $values[] = round((float) $row->total, 2);
        }

        if ($labels === []) {
            $labels = ['—'];
            $values = [0.0];
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{labels: list<string>, entradas: list<float>, saidas: list<float>}
     */
    private function cashflowLast7Days(int $userId): array
    {
        $labels = [];
        $entradas = [];
        $saidas = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->copy()->subDays($i)->startOfDay();
            $end = (clone $day)->endOfDay();
            $labels[] = $day->translatedFormat('D d/m');

            $in = (float) Charge::query()
                ->where('user_id', $userId)
                ->where('status', Charge::STATUS_PAGO)
                ->whereBetween('paid_at', [$day, $end])
                ->sum('amount');

            $out = (float) ContaPagar::query()
                ->where('user_id', $userId)
                ->where('status', ContaPagar::STATUS_PAGO)
                ->whereNotNull('data_pagamento')
                ->whereBetween('data_pagamento', [$day, $end])
                ->sum('valor');

            if ($out == 0.0) {
                $out = (float) Transacao::query()
                    ->where('user_id', $userId)
                    ->where('tipo', Transacao::TIPO_SAIDA)
                    ->where('status', Transacao::STATUS_CONCLUIDA)
                    ->whereBetween('ocorrido_em', [$day, $end])
                    ->sum('valor');
            }

            $entradas[] = round($in, 2);
            $saidas[] = round($out, 2);
        }

        return [
            'labels' => $labels,
            'entradas' => $entradas,
            'saidas' => $saidas,
        ];
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function reportsCountByMonthLast6(int $userId): array
    {
        return $this->monthlyAggregateLastNMonths(
            $userId,
            6,
            fn (int $uid, Carbon $start, Carbon $end) => (int) Relatorio::query()
                ->where('user_id', $uid)
                ->whereBetween('created_at', [$start, $end])
                ->count()
        );
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    private function reportsReceitaSumByMonthLast6(int $userId): array
    {
        return $this->monthlyAggregateLastNMonths(
            $userId,
            6,
            fn (int $uid, Carbon $start, Carbon $end) => round((float) Relatorio::query()
                ->where('user_id', $uid)
                ->whereBetween('created_at', [$start, $end])
                ->sum('receita_total'), 2),
            true
        );
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function reportsTotalCobrancasByMonthLast6(int $userId): array
    {
        return $this->monthlyAggregateLastNMonths(
            $userId,
            6,
            fn (int $uid, Carbon $start, Carbon $end) => (int) Relatorio::query()
                ->where('user_id', $uid)
                ->whereBetween('created_at', [$start, $end])
                ->sum('total_cobrancas')
        );
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    private function reportsValorAbertoByMonthLast6(int $userId): array
    {
        return $this->monthlyAggregateLastNMonths(
            $userId,
            6,
            fn (int $uid, Carbon $start, Carbon $end) => round((float) Relatorio::query()
                ->where('user_id', $uid)
                ->whereBetween('created_at', [$start, $end])
                ->sum('valor_em_aberto'), 2),
            true
        );
    }

    /**
     * @param  callable(int, \Carbon\Carbon, \Carbon\Carbon): float|int  $fn
     * @return array{labels: list<string>, values: list<float>|list<int>}
     */
    private function monthlyAggregateLastNMonths(int $userId, int $n, callable $fn, bool $floatValues = false): array
    {
        $labels = [];
        $values = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $month = now()->copy()->subMonths($i)->startOfMonth();
            $start = $month->copy()->startOfDay();
            $end = $month->copy()->endOfMonth()->endOfDay();
            $labels[] = $month->translatedFormat('M/y');
            $v = $fn($userId, $start, $end);
            $values[] = $floatValues ? round((float) $v, 2) : (int) $v;
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function reportsCountByCodigoTipo(int $userId): array
    {
        $rows = Relatorio::query()
            ->where('user_id', $userId)
            ->whereNotNull('codigo_tipo')
            ->selectRaw('codigo_tipo as c')
            ->selectRaw('COUNT(*) as cnt')
            ->groupBy('c')
            ->orderByDesc('cnt')
            ->get();

        $labels = [];
        $values = [];
        foreach ($rows as $row) {
            $labels[] = \App\Models\Relatorio::labelForCodigoTipo((string) $row->c);
            $values[] = (int) $row->cnt;
        }

        if ($labels === []) {
            $labels = ['—'];
            $values = [0];
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function reportsCountByEscopo(int $userId): array
    {
        $rows = Relatorio::query()
            ->where('user_id', $userId)
            ->selectRaw('escopo as e')
            ->selectRaw('COUNT(*) as cnt')
            ->groupBy('e')
            ->get();

        $labels = [];
        $values = [];
        foreach ($rows as $row) {
            $labels[] = \App\Models\Relatorio::escoposComLabel()[$row->e] ?? (string) $row->e;
            $values[] = (int) $row->cnt;
        }

        if ($labels === []) {
            $labels = ['—'];
            $values = [0];
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Dashboard: +4 KPIs de clientes + 2 gráficos (base real do comerciante).
     *
     * @return array{kpis: list<array{title: string, value: string, hint: string, tone: string}>, chartNewClients6m: array{labels: list<string>, values: list<int>}, chartClientsStatus: array{labels: list<string>, values: list<int>}}
     */
    public function dashboardClientExtras(int $userId): array
    {
        return [
            'kpis' => $this->merchantClientKpis($userId),
            'chartNewClients6m' => $this->newClientsByMonthLast6($userId),
            'chartClientsStatus' => $this->clientsActiveVsInadimplenteSplit($userId),
        ];
    }

    /**
     * Perfil: 4 KPIs + 4 conjuntos de dados para gráficos.
     *
     * @return array<string, mixed>
     */
    public function profilePageInsights(int $userId): array
    {
        return [
            'kpis' => $this->merchantClientKpis($userId),
            'newClients6m' => $this->newClientsByMonthLast6($userId),
            'clientsStatus' => $this->clientsActiveVsInadimplenteSplit($userId),
            'topClientsByRevenue' => $this->topClientsByPaidRevenue($userId),
            'chargesIssuedByMonth6' => $this->chargesIssuedByMonthLast6($userId),
        ];
    }

    /**
     * @return list<array{title: string, value: string, hint: string, tone: string}>
     */
    private function merchantClientKpis(int $userId): array
    {
        $total = (int) Client::where('user_id', $userId)->count();
        $inad = $this->countInadimplenteClients($userId);
        $ativos = max(0, $total - $inad);
        $novosMes = (int) Client::where('user_id', $userId)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
        $comCobranca = (int) Client::where('user_id', $userId)
            ->whereHas('charges', fn ($q) => $q->where('user_id', $userId))
            ->count();

        return [
            [
                'title' => 'Total de clientes',
                'value' => number_format($total, 0, ',', '.'),
                'hint' => 'Cadastros na sua conta',
                'tone' => 'brand',
            ],
            [
                'title' => 'Clientes ativos',
                'value' => number_format($ativos, 0, ',', '.'),
                'hint' => 'Sem cobrança vencida ou em atraso',
                'tone' => 'emerald',
            ],
            [
                'title' => 'Clientes inadimplentes',
                'value' => number_format($inad, 0, ',', '.'),
                'hint' => 'Com cobrança vencida ou pendente após vencimento',
                'tone' => 'red',
            ],
            [
                'title' => 'Com pelo menos uma cobrança',
                'value' => number_format($comCobranca, 0, ',', '.'),
                'hint' => 'Clientes que já receberam fatura',
                'tone' => 'brand',
            ],
        ];
    }

    private function countInadimplenteClients(int $userId): int
    {
        $v = Charge::STATUS_VENCIDO;
        $p = Charge::STATUS_PENDENTE;
        $today = now()->toDateString();

        return (int) Client::query()
            ->where('user_id', $userId)
            ->whereExists(function ($q) use ($userId, $v, $p, $today): void {
                $q->selectRaw('1')
                    ->from('charges')
                    ->whereColumn('charges.client_id', 'clients.id')
                    ->where('charges.user_id', $userId)
                    ->where(function ($q2) use ($v, $p, $today): void {
                        $q2->where('charges.status', $v)
                            ->orWhere(function ($q3) use ($p, $today): void {
                                $q3->where('charges.status', $p)
                                    ->whereDate('charges.due_date', '<', $today);
                            });
                    });
            })
            ->count();
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function newClientsByMonthLast6(int $userId): array
    {
        $labels = [];
        $values = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->copy()->subMonths($i)->startOfMonth();
            $start = $m->copy()->startOfDay();
            $end = $m->copy()->endOfMonth()->endOfDay();
            $labels[] = $m->translatedFormat('M/y');
            $values[] = (int) Client::query()
                ->where('user_id', $userId)
                ->whereBetween('created_at', [$start, $end])
                ->count();
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function clientsActiveVsInadimplenteSplit(int $userId): array
    {
        $total = (int) Client::where('user_id', $userId)->count();
        $inad = $this->countInadimplenteClients($userId);
        $ativos = max(0, $total - $inad);

        return [
            'labels' => ['Ativos', 'Inadimplentes'],
            'values' => [$ativos, $inad],
        ];
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function chargesIssuedByMonthLast6(int $userId): array
    {
        $labels = [];
        $values = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->copy()->subMonths($i)->startOfMonth();
            $start = $m->copy()->startOfDay();
            $end = $m->copy()->endOfMonth()->endOfDay();
            $labels[] = $m->translatedFormat('M/y');
            $values[] = (int) Charge::query()
                ->where('user_id', $userId)
                ->whereBetween('issued_at', [$start, $end])
                ->count();
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    private function topClientsByPaidRevenue(int $userId): array
    {
        $rows = DB::table('charges')
            ->join('clients', 'clients.id', '=', 'charges.client_id')
            ->where('charges.user_id', $userId)
            ->where('charges.status', Charge::STATUS_PAGO)
            ->groupBy('clients.id', 'clients.name')
            ->selectRaw('clients.name as client_name')
            ->selectRaw('SUM(charges.amount) as total')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $labels = [];
        $values = [];
        foreach ($rows as $row) {
            $name = (string) $row->client_name;
            $labels[] = mb_strlen($name) > 24 ? mb_substr($name, 0, 22).'…' : $name;
            $values[] = round((float) $row->total, 2);
        }

        if ($labels === []) {
            $labels = ['—'];
            $values = [0.0];
        }

        return ['labels' => $labels, 'values' => $values];
    }
}
