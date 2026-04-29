<?php

namespace App\Actions\Charges;

use App\Exceptions\FinancialServiceUnavailableException;
use App\Models\Charge;
use App\Models\User;
use App\Services\ChargeContaReceberSync;
use App\Services\ChargeInadimplenciaAggregator;
use App\Services\ChargeRecoveryNotifier;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Cria cobrança e sincroniza com a ClientBase. Sem fallback: falha da API reverte a transação.
 */
final class CreateMerchantChargeAction
{
    public function __construct(
        private readonly ClientBaseService $clientBase,
        private readonly ChargeRecoveryNotifier $chargeRecoveryNotifier,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Dados já validados (incl. client_id, amount, etc.), sem sync_clientbase/return_to.
     */
    public function execute(User $user, array $data): Charge
    {
        if ($user->enabledChargeMethods() === []) {
            throw new FinancialServiceUnavailableException(
                'Ative pelo menos um meio de cobrança no perfil antes de criar cobranças.'
            );
        }

        if (! $user->canSyncChargesToClientBase()) {
            throw new FinancialServiceUnavailableException(
                'Integração de pagamentos indisponível para esta conta. Configure seu token ClientBase nas Integrações do seu perfil.'
            );
        }

        $data['user_id'] = $user->id;
        $data = $this->applyUserFinancialPolicyDefaults($user, $data);
        $data = $this->normalizePaidAt($data);

        // Se for recorrente/parcelamento e não tiver título, gera um padrão
        if (empty($data['title'])) {
            $data['title'] = 'Cobrança Unnicapay';
        }

        try {
            $charge = DB::transaction(function () use ($user, $data): Charge {
                $charge = Charge::query()->create($data);
                $charge->load('client');

                // Gerar URL de checkout customizado (domínio próprio, não ClientBase)
                $charge->public_checkout_url = route('checkout.show', ['publicToken' => $charge->public_token]);
                $charge->use_custom_checkout = true;

                if ($user->canSyncChargesToClientBase()) {
                    if ($charge->client !== null) {
                        $this->clientBase->createCustomerRecordIfMissing($user, $charge->client);
                    }
                    $this->clientBase->syncChargeToClientBaseBillings($user, $charge->fresh(['client']));
                }

                $charge->save();
                ChargeContaReceberSync::sync($charge->fresh(['client']));
                ChargeInadimplenciaAggregator::syncForUser((int) $user->id);

                return $charge->fresh(['client']);
            });

            if ($charge->client !== null) {
                try {
                    $this->chargeRecoveryNotifier->sendChargeCreatedNotice($user, $charge->client, $charge);
                } catch (\Throwable $e) {
                    Log::warning('CreateMerchantChargeAction: falha ao enviar mensagem de criação de fatura', [
                        'charge_id' => $charge->id,
                        'user_id' => $user->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return $charge;
        } catch (FinancialServiceUnavailableException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            throw new FinancialServiceUnavailableException(
                'Serviço financeiro indisponível: '.$e->getMessage(),
                $e
            );
        }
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

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyUserFinancialPolicyDefaults(User $user, array $data): array
    {
        if (! array_key_exists('serasa_negativation_enabled', $data) || $data['serasa_negativation_enabled'] === null || $data['serasa_negativation_enabled'] === '') {
            $data['serasa_negativation_enabled'] = (bool) ($user->enable_negativacao_serasa ?? false);
        }
        if (! array_key_exists('serasa_negativation_after_days', $data) || empty($data['serasa_negativation_after_days'])) {
            $data['serasa_negativation_after_days'] = (int) ($user->dias_negativacao_serasa ?? 30);
        }
        if (! array_key_exists('interest_percent_month', $data) || $data['interest_percent_month'] === null || $data['interest_percent_month'] === '') {
            $data['interest_percent_month'] = (bool) ($user->enable_juros_mora ?? true)
                ? (float) ($user->juros_mora_percentual ?? 2.0)
                : 0.0;
        }
        if (! array_key_exists('fine_percent', $data) || $data['fine_percent'] === null || $data['fine_percent'] === '') {
            $data['fine_percent'] = (bool) ($user->enable_multa_atraso ?? true)
                ? (float) ($user->multa_atraso_percentual ?? 2.0)
                : 0.0;
        }
        if (! array_key_exists('on_time_discount_percent', $data) || $data['on_time_discount_percent'] === null || $data['on_time_discount_percent'] === '') {
            $data['on_time_discount_percent'] = (bool) ($user->enable_desconto_pagamento_dia ?? false)
                ? (float) ($user->desconto_pagamento_dia_percentual ?? 0.0)
                : 0.0;
        }

        return $data;
    }
}
