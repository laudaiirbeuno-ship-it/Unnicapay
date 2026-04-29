<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Charge;
use App\Models\Client;
use App\Models\Saque;
use App\Models\Transacao;
use App\Models\User;
use App\Models\WalletBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChargeWalletSaqueFlowTest extends TestCase
{
    use RefreshDatabase;

    private function merchantWithClient(): array
    {
        $user = User::factory()->create([
            'documentation_submitted_at' => now(),
            'allow_payment_pix' => true,
            'allow_payment_cartao' => false,
            'allow_payment_boleto' => false,
            'allow_payment_ted' => false,
        ]);
        $client = Client::factory()->create(['user_id' => $user->id]);

        return [$user, $client];
    }

    public function test_merchant_creates_cobranca_via_post_and_sees_redirect(): void
    {
        [$user, $client] = $this->merchantWithClient();

        $response = $this->actingAs($user)->post(route('cobrancas.store'), [
            'client_id' => $client->id,
            'amount' => '199.90',
            'status' => Charge::STATUS_PENDENTE,
            'category' => 'Teste fluxo',
            'issued_at' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
            'sync_clientbase' => false,
        ]);

        $response->assertRedirect(route('cobrancas.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('charges', [
            'user_id' => $user->id,
            'client_id' => $client->id,
            'amount' => '199.90',
            'status' => Charge::STATUS_PENDENTE,
        ]);
    }

    public function test_webhook_pagamento_credita_carteira_para_o_mesmo_merchant(): void
    {
        config(['services.clientbase.webhook_secret' => 'whsec_flow_test']);

        [$user, $client] = $this->merchantWithClient();

        $this->actingAs($user)->post(route('cobrancas.store'), [
            'client_id' => $client->id,
            'amount' => '75.25',
            'status' => Charge::STATUS_PENDENTE,
            'issued_at' => now()->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
            'sync_clientbase' => false,
        ])->assertSessionHas('success');

        $charge = Charge::query()->where('user_id', $user->id)->latest('id')->first();
        $this->assertNotNull($charge);

        $this->postJson('/api/webhooks/clientbase', [
            'id' => 'evt_flow_wallet_'.uniqid('', true),
            'event' => 'PAYMENT_RECEIVED',
            'metadata' => [
                'unnicapay_charge_id' => (string) $charge->id,
            ],
            'payment' => [
                'status' => 'RECEIVED',
            ],
        ], [
            'asaas-access-token' => 'whsec_flow_test',
        ])->assertOk()->assertJsonPath('replay', 'credited');

        $charge->refresh();
        $this->assertSame(Charge::STATUS_PAGO, $charge->status);

        $wallet = WalletBalance::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($wallet);
        $this->assertEquals('75.25', (string) $wallet->available_balance);
        $this->assertEquals('0.00', (string) $wallet->blocked_balance);

        $this->assertSame(1, Transacao::query()->where('user_id', $user->id)->where('charge_id', $charge->id)->count());
    }

    public function test_merchant_solicita_saque_reserva_saldo_disponivel_para_bloqueado(): void
    {
        config(['services.clientbase.webhook_secret' => 'whsec_saque_test']);
        config(['services.clientbase.withdrawal_path' => '']);

        [$user, $client] = $this->merchantWithClient();

        $charge = Charge::factory()->create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'status' => Charge::STATUS_PENDENTE,
            'amount' => '200.00',
        ]);

        $this->postJson('/api/webhooks/clientbase', [
            'id' => 'evt_saque_prep_'.uniqid('', true),
            'event' => 'PAYMENT_RECEIVED',
            'metadata' => ['unnicapay_charge_id' => (string) $charge->id],
            'payment' => ['status' => 'RECEIVED'],
        ], ['asaas-access-token' => 'whsec_saque_test'])->assertOk();

        $wallet = WalletBalance::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($wallet);
        $this->assertEquals('200.00', (string) $wallet->available_balance);

        $account = BankAccount::query()->create([
            'user_id' => $user->id,
            'bank_code' => '001',
            'agency' => '1234',
            'account' => '12345',
            'account_digit' => '6',
            'account_type' => 'corrente',
            'holder_name' => $user->name,
            'holder_document' => '52998224725',
            'pix_key' => 'teste+saque@example.com',
        ]);

        $response = $this->actingAs($user)->post(route('saques.store'), [
            'valor' => '50.00',
            'bank_account_id' => $account->id,
        ]);

        $response->assertRedirect(route('saques.index'));
        $response->assertSessionHas('success');

        $wallet->refresh();
        $this->assertEquals('150.00', (string) $wallet->available_balance);
        $this->assertEquals('50.00', (string) $wallet->blocked_balance);

        $saque = Saque::query()->where('user_id', $user->id)->latest('id')->first();
        $this->assertNotNull($saque);
        $this->assertSame(Saque::STATUS_SOLICITADO, $saque->status);
        $this->assertEquals('50.00', (string) $saque->valor);

        $this->assertSame(
            1,
            Transacao::query()
                ->where('user_id', $user->id)
                ->where('saque_id', $saque->id)
                ->where('categoria', Transacao::CAT_SAQUE)
                ->count()
        );
    }

    public function test_saques_index_e_transacoes_index_carregam_autenticado(): void
    {
        [$user] = $this->merchantWithClient();

        $this->actingAs($user)->get(route('saques.index'))->assertOk();
        $this->actingAs($user)->get(route('transacoes.index'))->assertOk();
    }
}
