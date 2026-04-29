<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Charge;
use App\Models\Client;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Support\Facades\Log;

/**
 * Cria uma cobrança de exemplo (pendente, PIX) para um cliente CRM do comerciante — usado pelos comandos demo.
 * Tenta enviar à ClientBase (product_links / billings) quando {@see User::canSyncChargesToClientBase()} for verdadeiro.
 */
final class MerchantDemoChargeService
{
    public function __construct(
        private readonly ClientBaseService $clientBaseService,
    ) {}

    /**
     * Prefere cliente com login de portal (`portal_user_id`); senão o mais recente do comerciante.
     */
    public function resolveDefaultClientForMerchant(User $merchant): ?Client
    {
        $q = Client::query()->where('user_id', $merchant->id);

        $withPortal = (clone $q)->whereNotNull('portal_user_id')->orderByDesc('id')->first();

        return $withPortal ?? $q->orderByDesc('id')->first();
    }

    public function createPendingPixCharge(User $merchant, Client $client, string $amount = '150.00', ?string $category = null): Charge
    {
        if (! $merchant->isComerciante()) {
            throw new \InvalidArgumentException('Apenas utilizadores com papel de comerciante podem ter esta cobrança de demo.');
        }

        if ((int) $client->user_id !== (int) $merchant->id) {
            throw new \InvalidArgumentException('O cliente não pertence a este comerciante.');
        }

        if ($merchant->enabledChargeMethods() === []) {
            $merchant->forceFill(['allow_payment_pix' => true])->save();
            $merchant->refresh();
        }

        $charge = Charge::query()->create([
            'user_id' => $merchant->id,
            'client_id' => $client->id,
            'amount' => $amount,
            'status' => Charge::STATUS_PENDENTE,
            'category' => $category ?? 'Cobrança demo (acesso comerciante)',
            'issued_at' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
            'serasa_negativation_enabled' => (bool) ($merchant->enable_negativacao_serasa ?? false),
            'serasa_negativation_after_days' => (int) ($merchant->dias_negativacao_serasa ?? 30),
            'interest_percent_month' => (bool) ($merchant->enable_juros_mora ?? true) ? (float) ($merchant->juros_mora_percentual ?? 2.0) : 0.0,
            'fine_percent' => (bool) ($merchant->enable_multa_atraso ?? true) ? (float) ($merchant->multa_atraso_percentual ?? 2.0) : 0.0,
            'on_time_discount_percent' => (bool) ($merchant->enable_desconto_pagamento_dia ?? false) ? (float) ($merchant->desconto_pagamento_dia_percentual ?? 0.0) : 0.0,
        ]);

        $charge = $charge->fresh(['client']);

        ChargeContaReceberSync::sync($charge);
        ChargeInadimplenciaAggregator::syncForUser((int) $merchant->id);

        $merchant = $merchant->fresh();
        if ($merchant->canSyncChargesToClientBase()) {
            try {
                $this->clientBaseService->createCustomerRecordIfMissing($merchant, $client);
                $this->clientBaseService->syncChargeToClientBaseBillings($merchant, $charge->fresh(['client']));
            } catch (\Throwable $e) {
                Log::warning('MerchantDemoChargeService: cobrança criada localmente; ClientBase não sincronizou.', [
                    'charge_id' => $charge->id,
                    'user_id' => $merchant->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $charge->fresh();
    }
}
