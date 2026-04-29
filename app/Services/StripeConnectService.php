<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Stripe\Account;
use Stripe\AccountLink;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Stripe;
use Stripe\StripeClient;

class StripeConnectService
{
    public function isConfigured(): bool
    {
        return is_string(config('services.stripe.secret')) && config('services.stripe.secret') !== '';
    }

    public function client(): StripeClient
    {
        Stripe::setApiKey((string) config('services.stripe.secret'));

        return new StripeClient((string) config('services.stripe.secret'));
    }

    /**
     * Cria a conta Connect (Express) na Stripe e guarda o ID no utilizador.
     */
    public function ensureConnectAccount(User $user): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        if ($user->managed_by_user_id !== null) {
            return null;
        }

        if ($user->stripe_connect_account_id) {
            return $user->stripe_connect_account_id;
        }

        try {
            $account = Account::create([
                'type' => 'express',
                'country' => (string) config('services.stripe.connect_country', 'BR'),
                'email' => $user->email,
                'capabilities' => [
                    'card_payments' => ['requested' => true],
                    'transfers' => ['requested' => true],
                ],
                'metadata' => [
                    'user_id' => (string) $user->id,
                    'app' => config('app.name'),
                ],
            ]);

            $user->forceFill([
                'stripe_connect_account_id' => $account->id,
            ])->save();

            $this->syncAccountFlagsFromStripe($user);

            return $account->id;
        } catch (ApiErrorException $e) {
            Log::error('Stripe Connect: falha ao criar conta', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Link de onboarding ou atualização de conta (hosted Stripe).
     */
    public function createAccountLink(User $user, string $type = 'account_onboarding'): ?string
    {
        if (! $this->isConfigured() || ! $user->stripe_connect_account_id) {
            return null;
        }

        try {
            $link = AccountLink::create([
                'account' => $user->stripe_connect_account_id,
                'refresh_url' => route('stripe.connect.refresh'),
                'return_url' => route('stripe.connect.return'),
                'type' => $type,
            ]);

            return $link->url;
        } catch (ApiErrorException $e) {
            Log::error('Stripe Connect: AccountLink', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function syncAccountFlagsFromStripe(User $user): void
    {
        if (! $this->isConfigured() || ! $user->stripe_connect_account_id) {
            return;
        }

        try {
            $account = Account::retrieve($user->stripe_connect_account_id);
            $user->forceFill([
                'stripe_charges_enabled' => (bool) $account->charges_enabled,
                'stripe_details_submitted' => (bool) $account->details_submitted,
                'stripe_payouts_enabled' => (bool) $account->payouts_enabled,
            ])->save();
        } catch (ApiErrorException $e) {
            Log::warning('Stripe Connect: sync conta', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Checkout (cartão) com cobrança direta na conta ligada (direct charge).
     *
     * @return array{url: string, id: string}|null
     */
    public function createCheckoutSessionForCharge(User $user, \App\Models\Charge $charge): ?array
    {
        if (! $this->isConfigured() || ! $user->stripe_connect_account_id) {
            return null;
        }

        if (! $user->stripe_charges_enabled) {
            return null;
        }

        $amountCents = (int) round((float) $charge->amount * 100);
        if ($amountCents < 50) {
            return null;
        }

        $feePercent = (float) config('services.stripe.application_fee_percent', 0);
        $applicationFee = $feePercent > 0
            ? (int) round($amountCents * ($feePercent / 100))
            : null;

        $params = [
            'mode' => 'payment',
            'client_reference_id' => (string) $charge->id,
            'metadata' => [
                'charge_id' => (string) $charge->id,
                'user_id' => (string) $user->id,
            ],
            'success_url' => route('cobrancas.stripe.success', ['cobranca' => $charge->id]).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('cobrancas.index'),
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'brl',
                        'product_data' => [
                            'name' => 'Cobrança #'.$charge->id,
                            'description' => 'Cliente: '.($charge->client?->name ?? '—'),
                        ],
                        'unit_amount' => $amountCents,
                    ],
                    'quantity' => 1,
                ],
            ],
        ];

        $paymentIntentData = [];
        if ($applicationFee !== null && $applicationFee > 0 && $applicationFee < $amountCents) {
            $paymentIntentData['application_fee_amount'] = $applicationFee;
        }
        if ($paymentIntentData !== []) {
            $params['payment_intent_data'] = $paymentIntentData;
        }

        try {
            $session = Session::create($params, [
                'stripe_account' => $user->stripe_connect_account_id,
            ]);

            return ['url' => $session->url, 'id' => $session->id];
        } catch (ApiErrorException $e) {
            Log::error('Stripe Checkout', [
                'charge_id' => $charge->id,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function retrieveCheckoutSession(User $user, string $sessionId): ?Session
    {
        if (! $this->isConfigured() || ! $user->stripe_connect_account_id) {
            return null;
        }

        try {
            return Session::retrieve(
                $sessionId,
                [],
                ['stripe_account' => $user->stripe_connect_account_id]
            );
        } catch (ApiErrorException $e) {
            Log::warning('Stripe Checkout retrieve', ['message' => $e->getMessage()]);

            return null;
        }
    }
}
