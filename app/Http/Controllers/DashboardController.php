<?php

namespace App\Http\Controllers;

use App\Models\PaymentSplit;
use App\Services\Analytics\MerchantChartAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $uid = (int) $request->user()->id;
        $inicioMes = now()->startOfMonth();
        $fimMes = now()->endOfMonth();

        $faturamentoMes = (float) \App\Models\Charge::query()
            ->where('user_id', $uid)
            ->whereBetween('issued_at', [$inicioMes, $fimMes])
            ->sum('amount');

        $recebidoMes = (float) \App\Models\Charge::query()
            ->where('user_id', $uid)
            ->where('status', \App\Models\Charge::STATUS_PAGO)
            ->whereBetween('paid_at', [$inicioMes, $fimMes])
            ->sum('amount');

        $inadimplentes = (int) \App\Models\Charge::query()
            ->where('user_id', $uid)
            ->whereIn('status', [\App\Models\Charge::STATUS_PENDENTE, \App\Models\Charge::STATUS_VENCIDO])
            ->where('due_date', '<', now()->startOfDay())
            ->count();

        $receitaAcumulada = (float) \App\Models\Charge::query()
            ->where('user_id', $uid)
            ->where('status', \App\Models\Charge::STATUS_PAGO)
            ->whereYear('paid_at', now()->year)
            ->sum('amount');

        $ultimasCobrancas = \App\Models\Charge::query()
            ->where('user_id', $uid)
            ->with('client:id,name')
            ->orderByDesc('issued_at')
            ->limit(10)
            ->get();

        $chartDataStandard = app(MerchantChartAnalyticsService::class)->standardFourCharts($uid);
        $dashboardClientExtras = app(MerchantChartAnalyticsService::class)->dashboardClientExtras($uid);

        return view('dashboard', [
            'faturamentoMes' => $faturamentoMes,
            'recebidoMes' => $recebidoMes,
            'inadimplentes' => $inadimplentes,
            'receitaAcumulada' => $receitaAcumulada,
            'ultimasCobrancas' => $ultimasCobrancas,
            'splitDashboard' => null,
            'chartDataStandard' => $chartDataStandard,
            'dashboardClientExtras' => $dashboardClientExtras,
        ]);
    }

    public function split(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $user = $request->user();
        $splitDashboard = null;

        if ($user !== null && Schema::hasTable('payment_splits')) {
            $uid = (int) $user->id;
            $base = PaymentSplit::query()->where('user_id', $uid);

            $splitDashboard = [
                'total' => (clone $base)->sum('amount'),
                'today' => (clone $base)->whereDate('created_at', now()->toDateString())->sum('amount'),
                'last7' => (clone $base)->where('created_at', '>=', now()->subDays(7))->sum('amount'),
                'month' => (clone $base)->where('created_at', '>=', now()->startOfMonth())->sum('amount'),
                'chart' => PaymentSplit::query()
                    ->where('user_id', $uid)
                    ->where('created_at', '>=', now()->subDays(30)->startOfDay())
                    ->select([DB::raw('DATE(created_at) as d'), DB::raw('SUM(amount) as total')])
                    ->groupBy('d')
                    ->orderBy('d')
                    ->get()
                    ->map(static fn ($row) => [
                        'date' => (string) $row->d,
                        'total' => (float) $row->total,
                    ])
                    ->values()
                    ->all(),
            ];
        }

        return view('split.index', [
            'splitDashboard' => $splitDashboard,
        ]);
    }
}
