<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\Client;
use App\Services\ClientBase\ClientBaseRemoteChargeListFetcher;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

final class RemoteCobrancaListingController extends Controller
{
    public function parcelamento(Request $request, ClientBaseRemoteChargeListFetcher $fetcher): View
    {
        return $this->render(
            $request,
            $fetcher,
            ClientBaseRemoteChargeListFetcher::KIND_INSTALLMENTS,
            'parcelamento.index',
            'Parcelamento',
            'Parcelas listadas',
        );
    }

    public function carnes(Request $request, ClientBaseRemoteChargeListFetcher $fetcher): View
    {
        return $this->render(
            $request,
            $fetcher,
            ClientBaseRemoteChargeListFetcher::KIND_CARNES,
            'carnes.index',
            'Carnês',
            'Parcelas do carnê',
        );
    }

    private function render(
        Request $request,
        ClientBaseRemoteChargeListFetcher $fetcher,
        string $kind,
        string $paginationRouteName,
        string $pageHeading,
        string $listTitle,
    ): View {
        $result = $fetcher->fetch($request->user(), $kind);
        /** @var list<\stdClass> $rows */
        $rows = $result['rows'];
        $statistics = is_array($result['statistics'] ?? null) ? $result['statistics'] : [];
        $meta = is_array($result['meta'] ?? null) ? $result['meta'] : [];

        $base = collect($rows);
        $total = $this->safeInt($statistics['total_count'] ?? null, $base->count());
        $pagas = $this->safeInt($statistics['total_paid'] ?? null, $base->where('status', Charge::STATUS_PAGO)->count());
        $pendentes = $base->where('status', Charge::STATUS_PENDENTE)->count();
        $vencidas = $base->where('status', Charge::STATUS_VENCIDO)->count();
        $totalRecebido = $this->safeFloat($statistics['total_received'] ?? null);
        $totalAReceber = $this->safeFloat($statistics['total_to_receive'] ?? null);
        $totalSemPagamento = $this->safeFloat($statistics['total_no_payment'] ?? null);
        $usingRemoteStatistics = $statistics !== [];

        $pct = static fn (int $part): int => $total > 0 ? (int) round(100 * $part / $total) : 0;

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 15;
        $slice = array_slice($rows, ($page - 1) * $perPage, $perPage);

        $cobrancas = new LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $page,
            ['path' => route($paginationRouteName)],
        );
        $cobrancas->withQueryString();

        $user = $request->user();
        $listingKind = $kind === ClientBaseRemoteChargeListFetcher::KIND_CARNES ? 'carne' : 'parcelamento';
        $returnToRoute = $kind === ClientBaseRemoteChargeListFetcher::KIND_CARNES ? 'carnes.index' : 'parcelamento.index';

        $clientes = Client::query()
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        $isCarne = $listingKind === 'carne';

        return view('cobrancas.remote-index', [
            'pageHeading' => $pageHeading,
            'listTitle' => $listTitle,
            'listingKind' => $listingKind,
            'createChargeKind' => $listingKind,
            'returnToRoute' => $returnToRoute,
            'metricTotalLabel' => $isCarne ? 'Parcelas (carnê)' : 'Parcelas na lista',
            'metricPaidLabel' => $isCarne ? 'Parcelas pagas (carnê)' : 'Parcelas pagas',
            'metricPendingLabel' => $isCarne ? 'Parcelas pendentes' : 'Parcelas pendentes',
            'metricOverdueLabel' => $isCarne ? 'Parcelas vencidas' : 'Parcelas vencidas',
            'createButtonLabel' => $isCarne ? 'Novo carnê' : 'Novo parcelamento',
            'createModalTitle' => $isCarne ? 'Novo carnê' : 'Novo parcelamento',
            'createModalHint' => $isCarne
                ? 'Valor total, número de parcelas e primeira data de vencimento.'
                : 'Valor total financiado, número de parcelas e primeira data de vencimento.',
            'clientes' => $clientes,
            'enabledChargeMethods' => $user->enabledChargeMethods(),
            'chargeMethodLabels' => \App\Models\User::chargeMethodLabels(),
            'totalCobrancas' => $total,
            'cobrancasPagas' => $pagas,
            'cobrancasPendentes' => $pendentes,
            'cobrancasVencidas' => $vencidas,
            'pctPagasSobreTotal' => $pct($pagas),
            'pctPendentesSobreTotal' => $pct($pendentes),
            'pctVencidasSobreTotal' => $pct($vencidas),
            'cobrancas' => $cobrancas,
            'offerClientBase' => $user->canSyncChargesToClientBase(),
            'remoteStatistics' => $statistics,
            'remoteMeta' => $meta,
            'usingRemoteStatistics' => $usingRemoteStatistics,
            'totalRecebido' => $totalRecebido,
            'totalAReceber' => $totalAReceber,
            'totalSemPagamento' => $totalSemPagamento,
        ]);
    }

    private function safeInt(mixed $value, int $fallback = 0): int
    {
        return is_numeric($value) ? (int) $value : $fallback;
    }

    private function safeFloat(mixed $value, float $fallback = 0.0): float
    {
        return is_numeric($value) ? (float) $value : $fallback;
    }
}
