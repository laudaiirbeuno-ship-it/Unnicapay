<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContaPagarRequest;
use App\Http\Requests\UpdateContaPagarRequest;
use App\Models\ContaPagar;
use App\Services\Analytics\MerchantChartAnalyticsService;
use App\Services\Analytics\MerchantPageExtraKpisService;
use App\Services\ClientBase\ClientBaseService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ContaPagarController extends Controller
{
    public function __construct(
        private readonly ClientBaseService $clientBaseService
    ) {}

    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;
        $today = now()->startOfDay();

        $base = ContaPagar::query()->where('user_id', $uid);

        $totalAPagar = (clone $base)->where('status', '!=', ContaPagar::STATUS_PAGO)->sum('valor');

        $startMonth = now()->copy()->startOfMonth();
        $endMonth = now()->copy()->endOfMonth();
        $pagoMes = (clone $base)
            ->where('status', ContaPagar::STATUS_PAGO)
            ->whereNotNull('data_pagamento')
            ->whereBetween('data_pagamento', [$startMonth, $endMonth])
            ->sum('valor');

        $emAberto = (clone $base)
            ->where('status', ContaPagar::STATUS_PENDENTE)
            ->whereDate('data_vencimento', '>=', $today)
            ->sum('valor');

        $vencidas = (clone $base)
            ->where(function ($q) use ($today) {
                $q->where('status', ContaPagar::STATUS_VENCIDO)
                    ->orWhere(function ($q2) use ($today) {
                        $q2->where('status', ContaPagar::STATUS_PENDENTE)
                            ->whereDate('data_vencimento', '<', $today);
                    });
            })
            ->sum('valor');

        $contas = ContaPagar::query()
            ->where('user_id', $uid)
            ->orderByDesc('data_vencimento')
            ->paginate(15)
            ->withQueryString();

        $chartDataStandard = app(MerchantChartAnalyticsService::class)->standardFourCharts($uid);
        $extraKpis = app(MerchantPageExtraKpisService::class)->forPage('contas-pagar', $uid);

        return view('contas-pagar.index', [
            'totalAPagar' => $totalAPagar,
            'pagoMes' => $pagoMes,
            'emAberto' => $emAberto,
            'vencidasValor' => $vencidas,
            'contas' => $contas,
            'chartDataStandard' => $chartDataStandard,
            'extraKpis' => $extraKpis,
        ]);
    }

    public function store(StoreContaPagarRequest $request): RedirectResponse
    {
        $data = $this->normalizeContaPagarInput($request->validated());
        $data['user_id'] = $request->user()->id;
        $data = $this->normalizeDataPagamento($data);

        $conta = ContaPagar::query()->create($data);

        $user = $request->user();
        if (! $user->canSyncAccountsPayableToClientBase()) {
            return redirect()->route('contas-pagar.index')
                ->with('success', 'Conta a pagar criada.');
        }

        try {
            $this->clientBaseService->syncAccountsPayableRecord($user, $conta->fresh());
        } catch (\Throwable $e) {
            Log::warning('ClientBase Accounts Payable: falha após criar conta local', [
                'conta_pagar_id' => $conta->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('contas-pagar.index')
                ->with('warning', 'Conta guardada localmente. Sincronização de contas a pagar: '.$e->getMessage());
        }

        return redirect()->route('contas-pagar.index')->with('success', 'Conta a pagar criada e sincronizada.');
    }

    public function update(UpdateContaPagarRequest $request, ContaPagar $contaPagar): RedirectResponse
    {
        abort_unless($contaPagar->user_id === $request->user()->id, 403);
        $data = $this->normalizeContaPagarInput($request->validated());
        $data = $this->normalizeDataPagamento($data);

        $contaPagar->update($data);

        $user = $request->user();
        if (! $user->canSyncAccountsPayableToClientBase()) {
            return redirect()->route('contas-pagar.index')
                ->with('success', 'Conta a pagar atualizada.');
        }

        try {
            $this->clientBaseService->syncAccountsPayableRecord($user, $contaPagar->fresh());
        } catch (\Throwable $e) {
            Log::warning('ClientBase Accounts Payable: falha após atualizar conta local', [
                'conta_pagar_id' => $contaPagar->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('contas-pagar.index')
                ->with('warning', 'Conta atualizada localmente. Sincronização de contas a pagar: '.$e->getMessage());
        }

        return redirect()->route('contas-pagar.index')->with('success', 'Conta a pagar atualizada e sincronizada.');
    }

    public function destroy(Request $request, ContaPagar $contaPagar): RedirectResponse
    {
        abort_unless($contaPagar->user_id === $request->user()->id, 403);

        $remoteError = null;
        try {
            if ($request->user()->canSyncAccountsPayableToClientBase()) {
                $this->clientBaseService->deleteAccountsPayableRecord($request->user(), $contaPagar);
            }
        } catch (\Throwable $e) {
            $remoteError = $e->getMessage();
            Log::warning('ClientBase Accounts Payable: falha ao remover remoto', [
                'conta_pagar_id' => $contaPagar->id,
                'message' => $remoteError,
            ]);
        }

        $contaPagar->delete();

        if ($remoteError !== null) {
            return redirect()->route('contas-pagar.index')
                ->with('warning', 'Conta removida localmente. Remoção no sistema remoto: '.$remoteError);
        }

        return redirect()->route('contas-pagar.index')->with('success', 'Conta a pagar removida.');
    }

    public function marcarPago(Request $request, ContaPagar $contaPagar): RedirectResponse
    {
        abort_unless($contaPagar->user_id === $request->user()->id, 403);

        $contaPagar->update([
            'status' => ContaPagar::STATUS_PAGO,
            'data_pagamento' => $contaPagar->data_pagamento ?? now(),
        ]);

        $user = $request->user();
        if (! $user->canSyncAccountsPayableToClientBase()) {
            return back()->with('success', 'Conta marcada como paga.');
        }

        try {
            $this->clientBaseService->syncAccountsPayableRecord($user, $contaPagar->fresh());
        } catch (\Throwable $e) {
            Log::warning('ClientBase Accounts Payable: falha ao sincronizar após marcar pago', [
                'conta_pagar_id' => $contaPagar->id,
                'message' => $e->getMessage(),
            ]);

            return back()->with('warning', 'Marcado como pago localmente. Sincronização: '.$e->getMessage());
        }

        return back()->with('success', 'Conta marcada como paga e sincronizada.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeContaPagarInput(array $data): array
    {
        $data['discount_amount'] = isset($data['discount_amount']) ? (float) $data['discount_amount'] : 0.0;
        $data['interest_amount'] = isset($data['interest_amount']) ? (float) $data['interest_amount'] : 0.0;
        $data['document_number'] = isset($data['document_number']) && trim((string) $data['document_number']) !== ''
            ? trim((string) $data['document_number'])
            : null;
        $data['supplier_document'] = isset($data['supplier_document']) && (string) $data['supplier_document'] !== ''
            ? (string) $data['supplier_document']
            : null;
        $data['notes'] = isset($data['notes']) && trim((string) $data['notes']) !== ''
            ? trim((string) $data['notes'])
            : null;
        $data['payment_method'] = isset($data['payment_method']) && trim((string) $data['payment_method']) !== ''
            ? trim((string) $data['payment_method'])
            : null;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeDataPagamento(array $data): array
    {
        if (($data['status'] ?? '') !== ContaPagar::STATUS_PAGO) {
            $data['data_pagamento'] = null;
        } elseif (empty($data['data_pagamento'])) {
            $data['data_pagamento'] = now();
        } else {
            $data['data_pagamento'] = Carbon::parse((string) $data['data_pagamento'])->startOfDay();
        }

        return $data;
    }
}
