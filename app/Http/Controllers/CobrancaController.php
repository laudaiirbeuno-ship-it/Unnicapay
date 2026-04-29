<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChargeRequest;
use App\Http\Requests\UpdateChargeRequest;
use App\Models\Charge;
use App\Models\Client;
use App\Models\Produto;
use App\Models\Transacao;
use App\Models\WalletBalance;
use App\Services\ChargeContaReceberSync;
use App\Services\ChargeInadimplenciaAggregator;
use App\Services\ChargeRecoveryNotifier;
use App\Actions\Charges\CreateMerchantChargeAction;
use App\Exceptions\FinancialServiceUnavailableException;
use App\Services\ClientBase\ClientBaseService;
use App\Support\CobrancaPresentRow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CobrancaController extends Controller
{
    public function __construct(
        private readonly ClientBaseService $clientBaseService,
        private readonly CreateMerchantChargeAction $createMerchantCharge,
    ) {}

    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;
        $user = $request->user();

        // Lista = cobranças locais do comerciante.
        $base = Charge::query()->where('user_id', $uid);

        $total = (clone $base)->count();
        $pagas = (clone $base)->where('status', Charge::STATUS_PAGO)->count();
        $pendentes = (clone $base)->where('status', Charge::STATUS_PENDENTE)->count();
        $vencidas = (clone $base)->where('status', Charge::STATUS_VENCIDO)->count();

        $cobrancas = Charge::query()
            ->where('user_id', $uid)
            ->with('client:id,name,phone')
            ->orderByDesc('issued_at')
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (Charge $c): CobrancaPresentRow => CobrancaPresentRow::fromCharge($c));

        $pctPagasSobreTotal = $total > 0 ? round(100 * $pagas / $total) : 0;
        $pctPendentesSobreTotal = $total > 0 ? round(100 * $pendentes / $total) : 0;
        $pctVencidasSobreTotal = $total > 0 ? round(100 * $vencidas / $total) : 0;

        $clientes = Client::query()
            ->where('user_id', $uid)
            ->orderBy('name')
            ->get(['id', 'name']);

        $enabledChargeMethods = $user->enabledChargeMethods();
        $chargeMethodLabels = \App\Models\User::chargeMethodLabels();
        $enabledChargeTypes = $user->enabledChargeTypes();
        $chargeTypeLabels = \App\Models\User::chargeTypeLabels();
        if ($user->isSuperAdmin()) {
            if ($enabledChargeMethods === []) {
                $enabledChargeMethods = array_keys($chargeMethodLabels);
            }
            if ($enabledChargeTypes === []) {
                $enabledChargeTypes = array_keys($chargeTypeLabels);
            }
        }

        $produtosCatalog = Produto::query()
            ->where('user_id', $uid)
            ->where('status', Produto::STATUS_ATIVO)
            ->orderBy('nome')
            ->get([
                'id',
                'nome',
                'tipo',
                'valor',
                'has_adhesion_fee',
                'adhesion_fee',
                'first_payment_delay_mode',
                'first_payment_custom_date',
                'redirect_after_payment_url',
            ]);

        return view('cobrancas.index', [
            'totalCobrancas' => $total,
            'cobrancasPagas' => $pagas,
            'cobrancasPendentes' => $pendentes,
            'cobrancasVencidas' => $vencidas,
            'pctPagasSobreTotal' => $pctPagasSobreTotal,
            'pctPendentesSobreTotal' => $pctPendentesSobreTotal,
            'pctVencidasSobreTotal' => $pctVencidasSobreTotal,
            'cobrancas' => $cobrancas,
            'clientes' => $clientes,
            'enabledChargeMethods' => $enabledChargeMethods,
            'chargeMethodLabels' => $chargeMethodLabels,
            'enabledChargeTypes' => $enabledChargeTypes,
            'chargeTypeLabels' => $chargeTypeLabels,
            'produtosCatalog' => $produtosCatalog,
            'offerClientBase' => $user->canSyncChargesToClientBase(),
            'useApiBillingsIndex' => false,
        ]);
    }

    /**
     * Tela inicial para nova cobrança (pré-seleciona o cliente quando informado).
     */
    public function create(Request $request): View
    {
        $cliente = null;
        if ($request->filled('cliente')) {
            $cliente = Client::query()
                ->where('user_id', $request->user()->id)
                ->find($request->integer('cliente'));
        }

        return view('cobrancas.create', [
            'cliente' => $cliente,
            'offerClientBase' => $request->user()->canSyncChargesToClientBase(),
        ]);
    }

    public function store(StoreChargeRequest $request): RedirectResponse
    {
        $allowedReturns = ['cobrancas.index', 'parcelamento.index', 'carnes.index'];
        $returnTo = $request->string('return_to')->toString();
        if (! in_array($returnTo, $allowedReturns, true)) {
            $returnTo = 'cobrancas.index';
        }

        if (! $request->user()->isSuperAdmin() && $request->user()->enabledChargeMethods() === []) {
            return redirect()
                ->route('profile.edit', ['tab' => 'meios-cobranca'])
                ->with('error', 'Ative pelo menos um meio de cobrança antes de criar cobranças.');
        }
        if (! $request->user()->isSuperAdmin() && $request->user()->enabledChargeTypes() === []) {
            return redirect()
                ->route('profile.edit', ['tab' => 'meios-cobranca'])
                ->with('error', 'Ative pelo menos um tipo de cobrança antes de criar cobranças.');
        }

        $data = $request->validated();
        unset($data['sync_clientbase'], $data['return_to'], $data['produto_id'], $data['charge_has_adhesion_fee']);

        $this->assertClientOwned($request, (int) $data['client_id']);

        try {
            $this->createMerchantCharge->execute($request->user(), $data);
        } catch (FinancialServiceUnavailableException $e) {
            return redirect()
                ->route($returnTo)
                ->with('error', $e->getMessage());
        }

        return redirect()->route($returnTo)->with('success', 'Cobrança criada com sucesso.');
    }

    public function criarLoteClientBase(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->canSyncChargesToClientBase()) {
            return back()->with('error', 'A integração de pagamentos não está disponível para a sua conta.');
        }

        $validated = $request->validate([
            'charge_kind' => ['sometimes', 'string', 'in:unica,carne,parcelamento,all'],
            'charge_ids' => ['sometimes', 'array'],
            'charge_ids.*' => ['integer'],
        ]);

        $kind = (string) ($validated['charge_kind'] ?? 'unica');
        $query = Charge::query()
            ->where('user_id', $user->id)
            ->whereNull('clientbase_product_link_uuid');
        if ($kind !== 'all') {
            $query->where('charge_kind', $kind);
        } else {
            $query->whereIn('charge_kind', ['unica', 'carne', 'parcelamento']);
        }

        $ids = $validated['charge_ids'] ?? null;
        if (is_array($ids) && $ids !== []) {
            $query->whereIn('id', $ids);
        }

        $charges = $query->with('client')->orderBy('id')->limit(200)->get()->all();
        if ($charges === []) {
            $kindLabel = match ($kind) {
                'carne' => 'carnê',
                'parcelamento' => 'parcelamento',
                'all' => 'cobranças selecionadas',
                default => 'cobrança única',
            };

            return back()->with('warning', 'Nenhuma '.$kindLabel.' elegível para lote (sem UUID remoto).');
        }

        try {
            $batch = $this->clientBaseService->createBillingsBatch($user, $charges);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Não foi possível criar lote de faturamento: '.$e->getMessage());
        }

        $msg = 'Lote enviado com sucesso ('.$batch['sent'].' cobranças).';
        if (($batch['linked'] ?? 0) < ($batch['sent'] ?? 0)) {
            $msg .= ' Parte das respostas não retornou UUID para vínculo local (vinculadas: '.(int) ($batch['linked'] ?? 0).').';
        }
        if (is_string($batch['message'] ?? null) && trim((string) $batch['message']) !== '') {
            $msg .= ' '.$batch['message'];
        }

        return back()->with('success', $msg);
    }

    public function update(UpdateChargeRequest $request, Charge $cobranca): RedirectResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);
        $wasPaid = $cobranca->status === Charge::STATUS_PAGO;
        if ($cobranca->countsAsDelinquent()) {
            return redirect()
                ->route('cobrancas.index')
                ->with('error', 'Cobranças em atraso não podem ser editadas.');
        }
        if (! $request->user()->isSuperAdmin() && $request->user()->enabledChargeMethods() === []) {
            return redirect()
                ->route('profile.edit', ['tab' => 'meios-cobranca'])
                ->with('error', 'Ative pelo menos um meio de cobrança antes de editar cobranças.');
        }
        if (! $request->user()->isSuperAdmin() && $request->user()->enabledChargeTypes() === []) {
            return redirect()
                ->route('profile.edit', ['tab' => 'meios-cobranca'])
                ->with('error', 'Ative pelo menos um tipo de cobrança antes de editar cobranças.');
        }

        $data = $request->validated();
        unset($data['charge_has_adhesion_fee']);
        $this->assertClientOwned($request, (int) $data['client_id']);
        $data = $this->normalizePaidAt($data);

        $strictRemote = filter_var(config('finance.strict_remote_sync', true), FILTER_VALIDATE_BOOL);
        $user = $request->user();

        if ($strictRemote) {
            try {
                DB::transaction(function () use ($cobranca, $data, $wasPaid, $user): void {
                    $cobranca->update($data);

                    if ($cobranca->status === Charge::STATUS_PAGO) {
                        $cobranca->forceFill([
                            'collection_reminder_stage' => 0,
                            'collection_last_reminder_at' => null,
                        ])->save();
                    }

                    $cobranca->refresh();
                    $nowPaid = $cobranca->status === Charge::STATUS_PAGO;

                    $this->clientBaseService->updateBillingOnClientBase($user, $cobranca);

                    if (! $wasPaid && $nowPaid) {
                        $this->clientBaseService->markChargePaidOnClientBase($user, $cobranca);
                    }

                    ChargeContaReceberSync::sync($cobranca->fresh(['client']));
                    ChargeInadimplenciaAggregator::syncForUser((int) $user->id);
                });
            } catch (\Throwable $e) {
                report($e);
                $msg = $e instanceof FinancialServiceUnavailableException
                    ? $e->getMessage()
                    : 'Não foi possível concluir a atualização (incluindo sincronização remota). '.$e->getMessage();

                return redirect()->route('cobrancas.index')->with('error', $msg);
            }

            return redirect()->route('cobrancas.index')->with('success', 'Cobrança atualizada com sucesso.');
        }

        $cobranca->update($data);

        if ($cobranca->status === Charge::STATUS_PAGO) {
            $cobranca->forceFill([
                'collection_reminder_stage' => 0,
                'collection_last_reminder_at' => null,
            ])->save();
        }

        $cobranca->refresh();
        $nowPaid = $cobranca->status === Charge::STATUS_PAGO;

        $remoteUpdateError = null;
        try {
            $this->clientBaseService->updateBillingOnClientBase($user, $cobranca);
        } catch (\Throwable $e) {
            $remoteUpdateError = $e->getMessage();
            Log::warning('ClientBase Cobranças: falha ao atualizar faturamento remoto', [
                'charge_id' => $cobranca->id,
                'message' => $remoteUpdateError,
            ]);
        }

        $remotePaidError = null;
        if (! $wasPaid && $nowPaid) {
            try {
                $this->clientBaseService->markChargePaidOnClientBase($user, $cobranca);
            } catch (\Throwable $e) {
                $remotePaidError = $e->getMessage();
                Log::warning('ClientBase Cobranças: falha ao marcar pago remoto', [
                    'charge_id' => $cobranca->id,
                    'message' => $remotePaidError,
                ]);
            }
        }

        ChargeContaReceberSync::sync($cobranca->fresh(['client']));
        ChargeInadimplenciaAggregator::syncForUser((int) $request->user()->id);

        if ($remoteUpdateError !== null && $remotePaidError !== null) {
            return redirect()->route('cobrancas.index')
                ->with('warning', 'Cobrança atualizada localmente. Atualização e liquidação no sistema remoto falharam: '
                    .$remoteUpdateError.' | '.$remotePaidError);
        }
        if ($remoteUpdateError !== null) {
            return redirect()->route('cobrancas.index')
                ->with('warning', 'Cobrança atualizada localmente. Atualização no sistema remoto: '.$remoteUpdateError);
        }
        if ($remotePaidError !== null) {
            return redirect()->route('cobrancas.index')
                ->with('warning', 'Cobrança atualizada localmente. Liquidação no sistema remoto: '.$remotePaidError);
        }

        return redirect()->route('cobrancas.index')->with('success', 'Cobrança atualizada com sucesso.');
    }

    public function destroy(Request $request, Charge $cobranca): RedirectResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);
        if ($cobranca->countsAsDelinquent()) {
            return redirect()
                ->route('cobrancas.index')
                ->with('error', 'Cobranças em atraso não podem ser excluídas.');
        }
        $ownerId = (int) $cobranca->user_id;
        $strictRemote = filter_var(config('finance.strict_remote_sync', true), FILTER_VALIDATE_BOOL);

        if ($strictRemote) {
            try {
                DB::transaction(function () use ($request, $cobranca, $ownerId): void {
                    if ($request->user()->canSyncChargesToClientBase()) {
                        $this->clientBaseService->deleteChargeRemoteRecords($request->user(), $cobranca);
                    }
                    $cobranca->delete();
                    ChargeInadimplenciaAggregator::syncForUser($ownerId);
                });
            } catch (\Throwable $e) {
                report($e);
                $msg = $e instanceof FinancialServiceUnavailableException
                    ? $e->getMessage()
                    : 'Não foi possível remover a cobrança (incluindo sincronização remota). '.$e->getMessage();

                return redirect()->route('cobrancas.index')->with('error', $msg);
            }

            return redirect()->route('cobrancas.index')->with('success', 'Cobrança removida com sucesso.');
        }

        $remoteError = null;
        try {
            if ($request->user()->canSyncChargesToClientBase()) {
                $this->clientBaseService->deleteChargeRemoteRecords($request->user(), $cobranca);
            }
        } catch (\Throwable $e) {
            $remoteError = $e->getMessage();
            Log::warning('ClientBase Cobranças: falha ao remover remoto', [
                'charge_id' => $cobranca->id,
                'message' => $remoteError,
            ]);
        }

        $cobranca->delete();
        ChargeInadimplenciaAggregator::syncForUser($ownerId);

        if ($remoteError !== null) {
            return redirect()->route('cobrancas.index')
                ->with('warning', 'Cobrança removida localmente. Remoção no sistema remoto: '.$remoteError);
        }

        return redirect()->route('cobrancas.index')->with('success', 'Cobrança removida com sucesso.');
    }

    public function gerarBoleto(Request $request, Charge $cobranca): RedirectResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);

        return back()->with('success', 'Boleto: use o link de pagamento na cobrança (checkout centralizado pela plataforma).');
    }

    public function detalhesFatura(Request $request, Charge $cobranca): JsonResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);

        if (! $request->user()->canSyncChargesToClientBase()) {
            return response()->json([
                'error' => true,
                'message' => 'A integração de pagamentos não está disponível para a sua conta.',
            ], 403);
        }

        $billingUuid = trim((string) ($cobranca->clientbase_product_link_uuid ?? ''));
        if ($billingUuid === '') {
            return response()->json([
                'error' => true,
                'message' => 'Esta cobrança não possui UUID de faturamento remoto.',
            ], 422);
        }

        try {
            $details = $this->clientBaseService->fetchBillingDetailsByUuid($request->user(), $billingUuid);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'error' => true,
                'message' => 'Não foi possível consultar a fatura remota: '.$e->getMessage(),
            ], 502);
        }

        if ($details === null) {
            return response()->json([
                'error' => true,
                'message' => 'Fatura não encontrada na integração.',
            ], 404);
        }

        return response()->json([
            'error' => false,
            'message' => $details['message'] ?? 'Fatura encontrada.',
            'record' => $details['record'] ?? [],
        ]);
    }

    public function simuladorParcelamento(Request $request): JsonResponse
    {
        if (! $request->user()->canSyncChargesToClientBase()) {
            return response()->json([
                'error' => true,
                'message' => 'A integração de pagamentos não está disponível para a sua conta.',
            ], 403);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'max_installments' => ['required', 'integer', 'min:1', 'max:12'],
            'max_installments_without_fee' => ['nullable', 'integer', 'min:1', 'max:12'],
            'by_installment_module' => ['nullable', 'boolean'],
            'payment_types' => ['nullable', 'array'],
            'payment_types.*' => ['string'],
        ]);
        if (
            isset($validated['max_installments_without_fee'])
            && (int) $validated['max_installments_without_fee'] > (int) $validated['max_installments']
        ) {
            return response()->json([
                'error' => true,
                'message' => 'max_installments_without_fee deve ser menor ou igual a max_installments.',
            ], 422);
        }

        try {
            $json = $this->clientBaseService->simulateCreditCardInstallments([
                'amount' => (float) $validated['amount'],
                'max_installments' => (int) $validated['max_installments'],
                'max_installments_without_fee' => isset($validated['max_installments_without_fee']) ? (int) $validated['max_installments_without_fee'] : null,
                'by_installment_module' => (bool) ($validated['by_installment_module'] ?? false),
                'payment_types' => isset($validated['payment_types']) && is_array($validated['payment_types']) ? $validated['payment_types'] : [],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'error' => true,
                'message' => 'Não foi possível executar a simulação: '.$e->getMessage(),
            ], 502);
        }

        return response()->json($json);
    }

    public function marcarVisualizadaClientBase(Request $request, Charge $cobranca): RedirectResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);

        if (! $request->user()->canSyncChargesToClientBase()) {
            return back()->with('error', 'A integração de pagamentos não está disponível para a sua conta.');
        }

        try {
            $this->clientBaseService->markBillingAsViewed($request->user(), $cobranca);
            $cobranca->increment('open_count');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Não foi possível marcar a fatura como visualizada: '.$e->getMessage());
        }

        return back()->with('success', 'Fatura marcada como visualizada na integração.');
    }

    public function cancelarPagamentoDiretoClientBase(Request $request, Charge $cobranca): RedirectResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);

        if (! $request->user()->canSyncChargesToClientBase()) {
            return back()->with('error', 'A integração de pagamentos não está disponível para a sua conta.');
        }

        $paymentUuid = trim((string) ($cobranca->clientbase_payment_uuid ?? ''));
        if ($paymentUuid === '') {
            return back()->with('error', 'Esta cobrança não possui UUID de pagamento direto para cancelamento.');
        }

        try {
            $this->clientBaseService->cancelDirectPayment($request->user(), $paymentUuid);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Não foi possível cancelar o pagamento direto: '.$e->getMessage());
        }

        $cobranca->forceFill([
            'status' => Charge::STATUS_PENDENTE,
            'paid_at' => null,
            'clientbase_payment_uuid' => null,
        ])->save();

        ChargeContaReceberSync::sync($cobranca->fresh(['client']));
        ChargeInadimplenciaAggregator::syncForUser((int) $cobranca->user_id);

        return back()->with('success', 'Pagamento direto cancelado com sucesso na integração.');
    }

    public function gerarPix(Request $request, Charge $cobranca): RedirectResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);

        return back()->with('success', 'PIX: use o link de pagamento na cobrança (checkout centralizado pela plataforma).');
    }

    public function cobrarCartao(Request $request, Charge $cobranca): RedirectResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);
        if (! $request->user()->canSyncChargesToClientBase()) {
            return back()->with('error', 'A integração de pagamentos não está disponível para a sua conta.');
        }

        $data = $request->validate([
            'holder_name' => ['required', 'string', 'max:120'],
            'card_number' => ['required', 'string', 'min:13', 'max:25'],
            'expiration_month' => ['required', 'string', 'regex:/^(0[1-9]|1[0-2])$/'],
            'expiration_year' => ['required', 'string', 'regex:/^\d{4}$/'],
            'cvv' => ['required', 'string', 'regex:/^\d{3,4}$/'],
        ]);

        try {
            $response = $this->clientBaseService->chargeBillingWithCreditCard($request->user(), $cobranca, $data);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Não foi possível realizar o pagamento no cartão: '.$e->getMessage());
        }

        $msg = is_string($response['message'] ?? null) ? (string) $response['message'] : 'Transação realizada com sucesso.';

        try {
            DB::transaction(function () use ($cobranca): void {
                $locked = Charge::query()->whereKey($cobranca->id)->lockForUpdate()->firstOrFail();
                $locked->forceFill([
                    'status' => Charge::STATUS_PAGO,
                    'paid_at' => now()->toDateString(),
                    'payment_method' => 'CARTAO',
                ])->save();

                ChargeContaReceberSync::sync($locked->fresh(['client']));
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('warning', $msg.' Pagamento confirmado na integração, mas o painel local não foi atualizado: '.$e->getMessage());
        }

        ChargeInadimplenciaAggregator::syncForUser((int) $cobranca->user_id);

        return back()->with('success', $msg);
    }

    public function marcarComoPaga(Request $request, Charge $cobranca): RedirectResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);

        if ($cobranca->status === Charge::STATUS_PAGO) {
            return back()->with('warning', 'Esta cobrança já está marcada como paga.');
        }

        $data = $request->validate([
            'amount_paid' => ['required', 'numeric', 'min:0.01'],
            'date_paid' => ['required', 'date_format:Y-m-d'],
            'direct_type' => ['required', 'string', 'in:boleto,pix,cartão_de_crédito,cartao_de_credito,dinheiro,transferência,transferencia'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $directType = (string) ($data['direct_type'] ?? '');
        $paymentMethod = match ($directType) {
            'pix' => 'PIX',
            'boleto' => 'BOLETO',
            'cartão_de_crédito', 'cartao_de_credito' => 'CARTAO',
            'transferência', 'transferencia' => 'TED',
            default => 'DINHEIRO',
        };
        $normalizedDirectType = match ($directType) {
            'cartao_de_credito' => 'cartão_de_crédito',
            'transferencia' => 'transferência',
            default => $directType,
        };

        $wasPaid = $cobranca->status === Charge::STATUS_PAGO;
        $cobranca->forceFill([
            'status' => Charge::STATUS_PAGO,
            'paid_at' => (string) $data['date_paid'],
            'payment_method' => $paymentMethod,
            'collection_reminder_stage' => 0,
            'collection_last_reminder_at' => null,
        ])->save();
        $cobranca->refresh();

        $remoteUpdateError = null;
        $remotePaidError = null;
        $user = $request->user();
        try {
            $this->clientBaseService->updateBillingOnClientBase($user, $cobranca);
        } catch (\Throwable $e) {
            $remoteUpdateError = $e->getMessage();
            Log::warning('ClientBase Cobranças: falha ao atualizar faturamento remoto ao marcar paga', [
                'charge_id' => $cobranca->id,
                'message' => $remoteUpdateError,
            ]);
        }
        if (! $wasPaid) {
            try {
                $this->clientBaseService->markChargePaidOnClientBase($user, $cobranca, [
                    'amount_paid' => (float) $data['amount_paid'],
                    'date_paid' => (string) $data['date_paid'],
                    'direct_type' => $normalizedDirectType,
                    'comment' => (string) ($data['comment'] ?? ''),
                ]);
            } catch (\Throwable $e) {
                $remotePaidError = $e->getMessage();
                Log::warning('ClientBase Cobranças: falha ao marcar paga no remoto', [
                    'charge_id' => $cobranca->id,
                    'message' => $remotePaidError,
                ]);
            }
        }

        ChargeContaReceberSync::sync($cobranca->fresh(['client']));
        ChargeInadimplenciaAggregator::syncForUser((int) $request->user()->id);

        if ($remoteUpdateError !== null && $remotePaidError !== null) {
            return back()->with('warning', 'Cobrança marcada como paga localmente. Atualização e liquidação no remoto falharam: '
                .$remoteUpdateError.' | '.$remotePaidError);
        }
        if ($remoteUpdateError !== null) {
            return back()->with('warning', 'Cobrança marcada como paga localmente. Atualização no remoto: '.$remoteUpdateError);
        }
        if ($remotePaidError !== null) {
            return back()->with('warning', 'Cobrança marcada como paga localmente. Liquidação no remoto: '.$remotePaidError);
        }

        return back()->with('success', 'Cobrança marcada como paga com sucesso.');
    }

    /**
     * Estorno na API remota (JWT MASTER), depois alinha cobrança e carteira locais.
     */
    public function estornarClientBase(Request $request, Charge $cobranca): RedirectResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);

        if (! $request->user()->canSyncChargesToClientBase()) {
            return back()->with('error', 'A integração de pagamentos não está disponível para a sua conta.');
        }

        $uuid = trim((string) ($cobranca->clientbase_payment_uuid ?? ''));
        if ($uuid === '') {
            return back()->with('error', 'Esta cobrança não tem identificador de pagamento externo para estornar.');
        }

        if ($cobranca->status !== Charge::STATUS_PAGO) {
            return back()->with('error', 'Só é possível estornar cobranças com status Pago.');
        }

        try {
            $this->clientBaseService->reverseTransaction($uuid, []);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Pagamentos: '.$e->getMessage());
        }

        try {
            DB::transaction(function () use ($cobranca): void {
                $locked = Charge::query()->whereKey($cobranca->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== Charge::STATUS_PAGO) {
                    throw new \RuntimeException('A cobrança já não está como Pago; atualize a página.');
                }

                $entrada = Transacao::query()
                    ->where('user_id', $locked->user_id)
                    ->where('charge_id', $locked->id)
                    ->where('tipo', Transacao::TIPO_ENTRADA)
                    ->where('categoria', Transacao::CAT_COBRANCA)
                    ->where('status', Transacao::STATUS_CONCLUIDA)
                    ->orderByDesc('id')
                    ->first();

                if ($entrada !== null) {
                    $amount = round((float) $entrada->valor, 2);

                    $wallet = WalletBalance::query()
                        ->where('user_id', $locked->user_id)
                        ->lockForUpdate()
                        ->first();

                    if ($wallet === null) {
                        WalletBalance::query()->create([
                            'user_id' => $locked->user_id,
                            'available_balance' => 0,
                            'pending_balance' => 0,
                            'blocked_balance' => 0,
                        ]);
                        $wallet = WalletBalance::query()
                            ->where('user_id', $locked->user_id)
                            ->lockForUpdate()
                            ->firstOrFail();
                    }

                    $avail = round((float) $wallet->available_balance, 2);
                    if ($avail + 0.00001 < $amount) {
                        throw new \RuntimeException(
                            'O estorno foi aceite no sistema de pagamentos, mas o saldo disponível (R$ '
                            .number_format($avail, 2, ',', '.')
                            .') não cobre o valor creditado por esta cobrança (R$ '
                            .number_format($amount, 2, ',', '.').'). Contacte o suporte para alinhar a carteira.'
                        );
                    }

                    $wallet->decrement('available_balance', $amount);

                    $entrada->forceFill(['status' => Transacao::STATUS_CANCELADA])->save();

                    Transacao::query()->create([
                        'user_id' => $locked->user_id,
                        'saque_id' => null,
                        'charge_id' => $locked->id,
                        'tipo' => Transacao::TIPO_SAIDA,
                        'categoria' => Transacao::CAT_AJUSTE,
                        'descricao' => 'Estorno cobrança #'.$locked->id,
                        'valor' => $amount,
                        'status' => Transacao::STATUS_CONCLUIDA,
                        'ocorrido_em' => now(),
                    ]);
                }

                $locked->forceFill([
                    'status' => Charge::STATUS_PENDENTE,
                    'paid_at' => null,
                    'clientbase_payment_uuid' => null,
                ])->save();

                ChargeContaReceberSync::sync($locked->fresh(['client']));
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with(
                'error',
                'O estorno foi registado no sistema de pagamentos, mas falhou ao atualizar o painel: '.$e->getMessage()
            );
        }

        ChargeInadimplenciaAggregator::syncForUser((int) $cobranca->user_id);

        return back()->with('success', 'Pagamento estornado; a cobrança voltou a Pendente no painel.');
    }

    public function reenviar(Request $request, Charge $cobranca, ChargeRecoveryNotifier $notifier): RedirectResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);

        $owner = $request->user();
        $cobranca->loadMissing('client');
        $client = $cobranca->client;
        if ($client === null) {
            return back()->with('error', 'Cliente não encontrado para esta cobrança.');
        }

        if ($owner->enabledChargeNotificationChannels() === []) {
            return back()->with('error', 'Ative pelo menos um canal de notificação no perfil (aba Canais de notificação).');
        }

        $stageIndex = min(2, max(0, (int) $cobranca->collection_reminder_stage));
        $results = $notifier->sendChargeReminder($owner, $client, $cobranca, $stageIndex);
        $ok = $results !== [] && in_array(true, $results, true);

        return back()->with(
            $ok ? 'success' : 'error',
            $ok
                ? 'Cobrança reenviada pelos canais habilitados.'
                : 'Não foi possível enviar (verifique integrações, telefone/e-mail do cliente e sessão WhatsApp).'
        );
    }

    /**
     * Antecipar cobrança: altera due_date para hoje.
     */
    public function antecipar(Request $request, Charge $cobranca): RedirectResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);

        // Validar: cobrança deve estar Pendente e vencimento no futuro
        if ($cobranca->status !== Charge::STATUS_PENDENTE) {
            return back()->with('error', 'Apenas cobranças com status Pendente podem ser antecipadas.');
        }

        $due = $cobranca->due_date ? \Carbon\Carbon::parse($cobranca->due_date) : null;
        $today = now()->toDateTimeString();
        if (!$due || $due->lessThanOrEqualTo($today)) {
            return back()->with('warning', 'Esta cobrança já está vencida ou vence hoje, não pode ser antecipada.');
        }

        try {
            DB::transaction(function () use ($cobranca, $request): void {
                $cobranca->forceFill(['due_date' => now()->toDateString()])->save();
                $cobranca->refresh();

                // Sincronizar com ClientBase se habilitado
                if ($request->user()->canSyncChargesToClientBase()) {
                    $this->clientBaseService->syncChargeToClientBaseBillings($request->user(), $cobranca);
                }

                ChargeContaReceberSync::sync($cobranca->fresh(['client']));
                ChargeInadimplenciaAggregator::syncForUser((int) $request->user()->id);
            });
        } catch (\Throwable $e) {
            report($e);
            $msg = $e instanceof FinancialServiceUnavailableException
                ? $e->getMessage()
                : 'Não foi possível antecipar a cobrança: ' . $e->getMessage();
            return back()->with('error', $msg);
        }

        return back()->with('success', 'Cobrança antecipada com sucesso para hoje.');
    }

    /**
     * Cancelar cobrança: altera status para "Cancelada".
     */
    public function cancelar(Request $request, Charge $cobranca): RedirectResponse
    {
        abort_unless($cobranca->user_id === $request->user()->id, 403);

        // Validar: cobrança não pode estar Pago ou em atraso
        if ($cobranca->status === Charge::STATUS_PAGO) {
            return back()->with('error', 'Cobranças pagas não podem ser canceladas.');
        }

        if ($cobranca->countsAsDelinquent()) {
            return back()->with('error', 'Cobranças em atraso não podem ser canceladas.');
        }

        try {
            DB::transaction(function () use ($cobranca, $request): void {
                $oldStatus = $cobranca->status;
                $cobranca->forceFill(['status' => 'Cancelada'])->save();
                $cobranca->refresh();

                // Sincronizar com ClientBase se habilitado
                if ($request->user()->canSyncChargesToClientBase()) {
                    $this->clientBaseService->syncChargeToClientBaseBillings($request->user(), $cobranca);
                }

                ChargeContaReceberSync::sync($cobranca->fresh(['client']));
                ChargeInadimplenciaAggregator::syncForUser((int) $request->user()->id);
            });
        } catch (\Throwable $e) {
            report($e);
            $msg = $e instanceof FinancialServiceUnavailableException
                ? $e->getMessage()
                : 'Não foi possível cancelar a cobrança: ' . $e->getMessage();
            return back()->with('error', $msg);
        }

        return back()->with('success', 'Cobrança cancelada com sucesso.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePaidAt(array $data): array
    {
        if (($data['status'] ?? '') !== Charge::STATUS_PAGO) {
            $data['paid_at'] = null;
        } elseif (empty($data['paid_at'])) {
            $data['paid_at'] = now()->toDateString();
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
