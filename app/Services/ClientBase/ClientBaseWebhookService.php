<?php

namespace App\Services\ClientBase;

use App\Models\Charge;
use App\Models\ClientbaseWebhookEvent;
use App\Models\Saque;
use App\Models\Subscription;
use App\Models\WalletBalance;
use App\Services\ChargeContaReceberSync;
use App\Services\ChargeInadimplenciaAggregator;
use App\Services\Finance\PaymentSplitSettlementService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Webhooks ClientBase — formato oficial `{ "event", "payload" }` e variantes legadas.
 *
 * @see https://github.com/igorclientbase/clientbase_webhooks
 */
final class ClientBaseWebhookService
{
    public function __construct(
        private readonly PaymentSplitSettlementService $paymentSplitSettlement,
    ) {}

    public function verifyToken(Request $request): void
    {
        $secret = config('services.clientbase.webhook_secret');
        if ($secret === null || trim((string) $secret) === '') {
            if (app()->environment('production')) {
                abort(503, 'Webhook de liquidação não configurado (segredo em falta no servidor).');
            }

            return;
        }

        $headerName = (string) config('services.clientbase.webhook_token_header', 'asaas-access-token');
        $sent = $request->header($headerName);
        if ($sent === null || $sent === '') {
            $sent = $request->bearerToken();
        }
        if ($sent === null || $sent === '' || ! hash_equals(trim((string) $secret), trim((string) $sent))) {
            abort(401);
        }
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function process(array $payload): array
    {
        [$eventName, $inner] = $this->parseEventAndInner($payload);

        $eventId = trim((string) Arr::get($payload, 'id', ''));
        if ($eventId === '') {
            $eventId = 'sha256:'.hash('sha256', json_encode($payload) ?: '');
        }

        Log::debug('ClientBase webhook recebido', [
            'event_id' => $eventId,
            'event' => $eventName,
            'payload_keys' => array_keys($payload),
        ]);

        $eventLower = strtolower($eventName);

        if (str_starts_with($eventLower, 'billing.')) {
            return $this->handleBilling($eventLower, $inner, $payload, $eventId);
        }

        if (str_starts_with($eventLower, 'credit_card_charge.')) {
            return $this->handleCreditCardCharge($eventLower, $inner, $eventId);
        }

        if (str_starts_with($eventLower, 'recurrence.')) {
            return $this->handleRecurrence($eventLower, $inner, $eventId);
        }

        if (str_starts_with($eventLower, 'transfer.')) {
            return $this->handleTransfer($eventLower, $inner, $eventId);
        }

        if (str_starts_with($eventLower, 'nfse.')) {
            Log::info('ClientBase webhook NFSe (registo apenas)', ['event' => $eventName, 'event_id' => $eventId]);

            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'nfse_logged']];
        }

        if (str_starts_with($eventLower, 'contract.')) {
            Log::info('ClientBase webhook contrato (registo apenas)', ['event' => $eventName, 'event_id' => $eventId]);

            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'contract_logged']];
        }

        // Legado / desconhecido: tenta fluxo de liquidação se parecer pagamento
        return $this->handleLegacyOrUnknown($payload, $eventId, $eventName);
    }

    /**
     * @return array{0:string,1:array<string,mixed>}
     */
    private function parseEventAndInner(array $raw): array
    {
        $event = trim((string) (Arr::get($raw, 'event') ?? Arr::get($raw, 'type') ?? ''));

        $inner = [];
        if (isset($raw['payload']) && is_array($raw['payload'])) {
            $inner = $raw['payload'];
        }

        if ($event === '' && isset($raw['status'], $raw['uuid']) && isset($raw['signatories'])) {
            $event = 'contract.current';
            $inner = $raw;
        }

        if ($event === '' && $inner === [] && $raw !== []) {
            $inner = $raw;
        }

        return [$event, $inner];
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function handleBilling(string $eventLower, array $inner, array $raw, string $eventId): array
    {
        $charge = $this->resolveCharge($raw, $inner);

        if ($charge === null) {
            Log::info('ClientBase webhook billing: cobrança local não encontrada.', [
                'event' => $eventLower,
                'event_id' => $eventId,
            ]);

            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'ignored_no_charge']];
        }

        if ($eventLower === 'billing.paid') {
            $merged = $this->mergeForSettlement($raw, $inner);

            return $this->processSettlement($merged, $eventId, $eventLower, $charge);
        }

        return $this->applyBillingSideEffect($eventLower, $inner, $charge);
    }

    /**
     * Corpo «achatado» para liquidação: mesmos caminhos Arr::get do fluxo antigo + aninhamento oficial.
     *
     * @return array<string,mixed>
     */
    private function mergeForSettlement(array $raw, array $inner): array
    {
        $paid = $this->firstPaymentWithStatus($inner, 'paid');

        $out = $raw;
        $out['record'] = $inner;
        $out['billing'] = $inner;
        $out['data'] = $inner;
        if ($paid !== null) {
            $out['payment'] = $paid;
        }

        return $out;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function firstPaymentWithStatus(array $inner, string $wantStatus): ?array
    {
        $payments = Arr::get($inner, 'payments');
        if (! is_array($payments)) {
            return null;
        }
        $want = strtolower($wantStatus);
        foreach ($payments as $p) {
            if (! is_array($p)) {
                continue;
            }
            if (strtolower((string) ($p['status'] ?? '')) === $want) {
                return $p;
            }
        }

        return null;
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function processSettlement(array $payload, string $eventId, string $eventName, Charge $charge): array
    {
        if (! $this->payloadIndicatesSettlement($payload)) {
            Log::info('ClientBase webhook: billing.paid sem dados de liquidação reconhecidos.', [
                'event_id' => $eventId,
                'charge_id' => $charge->id,
            ]);

            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'ignored_not_settlement']];
        }

        try {
            return DB::transaction(function () use ($payload, $eventId, $eventName, $charge) {
                try {
                    ClientbaseWebhookEvent::query()->create([
                        'event_id' => $eventId,
                        'event_name' => $eventName !== '' ? $eventName : null,
                        'processed_at' => null,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'duplicate']];
                }

                /** @var Charge $locked */
                $locked = Charge::query()->whereKey($charge->id)->lockForUpdate()->firstOrFail();

                if ($locked->status === Charge::STATUS_PAGO) {
                    ClientbaseWebhookEvent::query()->where('event_id', $eventId)->update(['processed_at' => now()]);

                    return [
                        'status' => 200,
                        'body' => ['ok' => true, 'replay' => 'already_paid', 'charge_id' => $locked->id],
                    ];
                }

                $paidAt = Arr::get($payload, 'payment.confirmedDate')
                    ?? Arr::get($payload, 'record.date_paid')
                    ?? Arr::get($payload, 'billing.date_paid')
                    ?? Arr::get($payload, 'record.confirmed_at')
                    ?? now()->toDateString();

                $method = $this->guessPaymentMethod($payload) ?? $locked->payment_method;
                $paymentUuid = $this->extractPaymentUuid($payload);

                $locked->forceFill([
                    'status' => Charge::STATUS_PAGO,
                    'paid_at' => $paidAt,
                    'payment_method' => $method,
                    'collection_reminder_stage' => 0,
                    'collection_last_reminder_at' => null,
                    'clientbase_payment_uuid' => $paymentUuid ?? $locked->clientbase_payment_uuid,
                ])->save();

                if ($locked->user) {
                    $locked->user->notify(new \App\Notifications\AppNotification(
                        'Pagamento Recebido',
                        'O pagamento da cobrança #'.$locked->id.' no valor de R$ '.number_format((float) $locked->amount, 2, ',', '.').' foi confirmado via '.($method ?? 'sistema').'.',
                        'invoice_paid',
                        route('cobrancas.index')
                    ));
                }

                ChargeContaReceberSync::sync($locked->fresh(['client']));
                ChargeInadimplenciaAggregator::syncForUser((int) $locked->user_id);

                WalletBalance::query()->firstOrCreate(
                    ['user_id' => $locked->user_id],
                    ['available_balance' => 0, 'pending_balance' => 0, 'blocked_balance' => 0],
                );

                $this->paymentSplitSettlement->applyForPaidCharge($locked->fresh(), $eventId);

                ClientbaseWebhookEvent::query()->where('event_id', $eventId)->update(['processed_at' => now()]);

                Log::info('ClientBase webhook billing.paid processado.', [
                    'charge_id' => $locked->id,
                    'method' => $method,
                ]);

                return [
                    'status' => 200,
                    'body' => [
                        'ok' => true,
                        'replay' => 'credited',
                        'charge_id' => $locked->id,
                        'user_id' => $locked->user_id,
                        'event' => $eventName,
                    ],
                ];
            });
        } catch (UniqueConstraintViolationException) {
            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'duplicate']];
        }
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function applyBillingSideEffect(string $eventLower, array $inner, Charge $charge): array
    {
        $status = strtolower((string) (Arr::get($inner, 'status') ?? ''));

        if (in_array($eventLower, ['billing.overdue'], true) || $status === 'overdue') {
            if ($charge->status === Charge::STATUS_PENDENTE) {
                $charge->forceFill(['status' => Charge::STATUS_VENCIDO])->save();
            }

            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'billing_status', 'charge_id' => $charge->id]];
        }

        if (in_array($eventLower, [
            'billing.pending',
            'billing.created_payment',
            'billing.open_payment',
        ], true) || in_array($status, ['pending', 'created_payment', 'open_payment'], true)) {
            if ($charge->status !== Charge::STATUS_PAGO) {
                $charge->forceFill(['status' => Charge::STATUS_PENDENTE])->save();
            }

            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'billing_status', 'charge_id' => $charge->id]];
        }

        if (in_array($eventLower, ['billing.cancelled', 'billing.cancelling', 'billing.expiring', 'billing.no_payment'], true)) {
            Log::info('ClientBase webhook billing (estado terminal/intermediário)', [
                'event' => $eventLower,
                'charge_id' => $charge->id,
                'remote_status' => $status,
            ]);
        }

        return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'billing_ack', 'charge_id' => $charge->id]];
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function handleCreditCardCharge(string $eventLower, array $inner, string $eventId): array
    {
        $billingInner = isset($inner['billing']) && is_array($inner['billing']) ? $inner['billing'] : [];
        $raw = ['payload' => $inner, 'event' => $eventLower];
        $charge = $this->resolveCharge($raw, $billingInner !== [] ? $billingInner : $inner);

        Log::info('ClientBase webhook credit_card_charge', [
            'event' => $eventLower,
            'event_id' => $eventId,
            'charge_id' => $charge?->id,
        ]);

        if ($charge !== null && $eventLower === 'credit_card_charge.failed' && $charge->user) {
            $desc = (string) (Arr::get($inner, 'credit_card_charge.description') ?? 'Tentativa de cobrança no cartão falhou.');
            $charge->user->notify(new \App\Notifications\AppNotification(
                'Falha no cartão',
                'Cobrança #'.$charge->id.': '.$desc,
                'card_charge_failed',
                route('cobrancas.index')
            ));
        }

        return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'credit_card_handled']];
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function handleRecurrence(string $eventLower, array $inner, string $eventId): array
    {
        $uuid = is_string(Arr::get($inner, 'uuid')) ? trim((string) Arr::get($inner, 'uuid')) : '';
        if ($uuid === '') {
            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'recurrence_no_uuid']];
        }

        $sub = Subscription::query()->where('clientbase_recurrence_uuid', $uuid)->first();
        if ($sub === null) {
            Log::info('ClientBase webhook recurrence: assinatura local não encontrada.', [
                'event' => $eventLower,
                'recurrence_uuid' => $uuid,
                'event_id' => $eventId,
            ]);

            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'ignored_no_subscription']];
        }

        $remote = strtolower((string) (Arr::get($inner, 'status') ?? ''));

        $newStatus = match ($eventLower) {
            'recurrence.pending' => Subscription::STATUS_PAUSADA,
            'recurrence.active' => Subscription::STATUS_ATIVA,
            'recurrence.cancelled' => Subscription::STATUS_CANCELADA,
            'recurrence.finished' => Subscription::STATUS_CANCELADA,
            'recurrence.updated', 'recurrence.update' => null,
            'recurrence.credit_card_assigned' => null,
            default => null,
        };

        if ($newStatus !== null && $sub->status !== $newStatus) {
            $sub->forceFill(['status' => $newStatus])->save();
        }

        if (in_array($eventLower, ['recurrence.updated', 'recurrence.update'], true) && isset($inner['amount'])) {
            $sub->forceFill(['amount' => (float) $inner['amount']])->save();
        }

        if (in_array($eventLower, ['recurrence.updated', 'recurrence.update'], true) && ! empty($inner['first_due_date'])) {
            try {
                $sub->forceFill(['next_charge_date' => $inner['first_due_date']])->save();
            } catch (\Throwable) {
                // ignora formato inválido
            }
        }

        Log::info('ClientBase webhook recurrence processado', [
            'event' => $eventLower,
            'subscription_id' => $sub->id,
            'remote_status' => $remote,
            'event_id' => $eventId,
        ]);

        return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'recurrence_ok', 'subscription_id' => $sub->id]];
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function handleTransfer(string $eventLower, array $inner, string $eventId): array
    {
        $uuid = is_string(Arr::get($inner, 'uuid')) ? trim((string) Arr::get($inner, 'uuid')) : '';
        if ($uuid === '') {
            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'transfer_no_uuid']];
        }

        $saque = Saque::query()->where('clientbase_transfer_ref', $uuid)->first();
        if ($saque === null) {
            Log::info('ClientBase webhook transfer: saque local não encontrado.', [
                'event' => $eventLower,
                'transfer_uuid' => $uuid,
                'event_id' => $eventId,
            ]);

            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'ignored_no_withdrawal']];
        }

        $map = [
            'transfer.pending' => Saque::STATUS_PROCESSANDO,
            'transfer.succeeded' => Saque::STATUS_CONCLUIDO,
            'transfer.confirmed' => Saque::STATUS_CONCLUIDO,
            'transfer.canceled' => Saque::STATUS_RECUSADO,
            'transfer.failed' => Saque::STATUS_RECUSADO,
        ];
        $new = $map[$eventLower] ?? null;
        if ($new !== null && $saque->status !== $new) {
            $patch = ['status' => $new];
            if ($new === Saque::STATUS_CONCLUIDO) {
                $patch['concluido_em'] = now();
            }
            $saque->forceFill($patch)->save();
        }

        return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'transfer_ok', 'saque_id' => $saque->id]];
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function handleLegacyOrUnknown(array $payload, string $eventId, string $eventName): array
    {
        $charge = $this->resolveCharge($payload, isset($payload['payload']) && is_array($payload['payload']) ? $payload['payload'] : []);

        if ($charge === null) {
            Log::info('ClientBase webhook legado: cobrança não encontrada.', [
                'event' => $eventName,
                'event_id' => $eventId,
            ]);

            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'ignored_no_charge']];
        }

        if (! $this->payloadIndicatesSettlement($payload)) {
            return ['status' => 200, 'body' => ['ok' => true, 'replay' => 'ignored_unknown_event']];
        }

        return $this->processSettlement($payload, $eventId, $eventName, $charge);
    }

    private function resolveCharge(array $raw, array $inner): ?Charge
    {
        $blobs = [$raw, $inner];
        if (isset($inner['billing']) && is_array($inner['billing'])) {
            $blobs[] = $inner['billing'];
        }

        $metaPaths = [
            'metadata.unnicapay_charge_id',
            'record.metadata.unnicapay_charge_id',
            'billing.metadata.unnicapay_charge_id',
            'payment.metadata.unnicapay_charge_id',
            'product_link.metadata.unnicapay_charge_id',
            'data.metadata.unnicapay_charge_id',
        ];
        foreach ($blobs as $blob) {
            foreach ($metaPaths as $path) {
                $rawId = Arr::get($blob, $path);
                if ($rawId !== null && $rawId !== '' && is_numeric($rawId)) {
                    $id = (int) $rawId;
                    if ($id > 0) {
                        $c = Charge::query()->find($id);
                        if ($c !== null) {
                            return $c;
                        }
                    }
                }
            }
        }

        $uuidPaths = [
            'uuid',
            'billing.uuid',
            'product_link.uuid',
            'record.uuid',
            'data.uuid',
        ];
        foreach ($blobs as $blob) {
            foreach ($uuidPaths as $path) {
                $uuid = Arr::get($blob, $path);
                if (is_string($uuid) && $uuid !== '') {
                    $c = Charge::query()->where('clientbase_product_link_uuid', $uuid)->first();
                    if ($c !== null) {
                        return $c;
                    }
                }
            }
        }

        return null;
    }

    private function payloadIndicatesSettlement(array $payload): bool
    {
        $name = strtoupper(str_replace('.', '_', trim((string) (Arr::get($payload, 'event') ?? Arr::get($payload, 'type') ?? ''))));

        /** @var list<string> $exact */
        $exact = config('services.clientbase.webhook_paid_events', [
            'billing.paid',
            'BILLING_PAID',
            'PAYMENT_RECEIVED',
            'PAYMENT_CONFIRMED',
            'CHARGE_PAID',
            'PRODUCT_LINK_PAID',
            'BILLING_RECEIVED',
            'BILLING_CONFIRMED',
        ]);
        foreach ($exact as $e) {
            if ($e === '') {
                continue;
            }
            $u = strtoupper(str_replace('.', '_', trim($e)));
            if ($name === $u) {
                return true;
            }
        }

        $partials = config('services.clientbase.webhook_paid_event_substrings', [
            'PAYMENT_RECEIVED',
            'BILLING_PAID',
            'BILLING_CONFIRMED',
            'CHARGE_PAID',
            'PRODUCT_LINK_PAID',
        ]);
        foreach ($partials as $p) {
            if ($p !== '' && str_contains($name, strtoupper(str_replace('.', '_', $p)))) {
                return true;
            }
        }

        $statusPaths = [
            'payment.status',
            'billing.status',
            'record.status',
            'charge.status',
            'data.status',
            'payload.status',
        ];
        $paidStatuses = ['RECEIVED', 'CONFIRMED', 'RECEBIDO', 'LIQUIDATED', 'PAID', 'PAGO', 'SETTLED', 'COMPLETED'];
        foreach ($statusPaths as $path) {
            $st = strtoupper(trim((string) Arr::get($payload, $path)));
            if ($st !== '' && in_array($st, $paidStatuses, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * UUID do pagamento na ClientBase.
     */
    private function extractPaymentUuid(array $payload): ?string
    {
        $paths = [
            'payment.uuid',
            'record.payment.uuid',
            'billing.payment_uuid',
            'data.payment.uuid',
        ];
        foreach ($paths as $path) {
            $v = Arr::get($payload, $path);
            if (is_string($v) && trim($v) !== '') {
                return trim($v);
            }
        }

        $record = Arr::get($payload, 'record');
        if (is_array($record)) {
            $paid = $this->firstPaymentWithStatus($record, 'paid');
            if ($paid !== null && isset($paid['uuid']) && is_string($paid['uuid']) && trim($paid['uuid']) !== '') {
                return trim($paid['uuid']);
            }
        }

        $billing = Arr::get($payload, 'billing');
        if (is_array($billing)) {
            $paid = $this->firstPaymentWithStatus($billing, 'paid');
            if ($paid !== null && isset($paid['uuid']) && is_string($paid['uuid']) && trim($paid['uuid']) !== '') {
                return trim($paid['uuid']);
            }
        }

        return null;
    }

    private function guessPaymentMethod(array $payload): ?string
    {
        $raw = Arr::get($payload, 'payment.payment_type')
            ?? Arr::get($payload, 'payment.billingType')
            ?? Arr::get($payload, 'billing.payment_type')
            ?? Arr::get($payload, 'record.payment_type')
            ?? Arr::get($payload, 'billing.billing_type');

        if (! is_string($raw)) {
            return null;
        }

        $u = strtoupper($raw);
        if (str_contains($u, 'PIX')) {
            return 'PIX';
        }
        if (str_contains($u, 'BOLETO')) {
            return 'Boleto';
        }
        if (str_contains($u, 'CREDIT') || str_contains($u, 'CARD')) {
            return 'Cartão';
        }

        return null;
    }
}
