<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\Client;
use App\Models\ClientbaseWebhookEvent;
use App\Models\Transacao;
use App\Models\User;
use App\Models\WalletBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientBaseWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_liquida_cobranca_credita_carteira_e_registra_transacao(): void
    {
        config(['services.clientbase.webhook_secret' => 'whsec_test']);

        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $charge = Charge::factory()->create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'status' => Charge::STATUS_PENDENTE,
            'amount' => '100.50',
            'clientbase_product_link_uuid' => '550e8400-e29b-41d4-a716-446655440000',
        ]);

        $response = $this->postJson('/api/webhooks/clientbase', [
            'id' => 'evt_webhook_unique_1',
            'event' => 'PAYMENT_RECEIVED',
            'metadata' => [
                'unnicapay_charge_id' => (string) $charge->id,
            ],
            'payment' => [
                'status' => 'RECEIVED',
            ],
        ], [
            'asaas-access-token' => 'whsec_test',
        ]);

        $response->assertOk();
        $response->assertJsonPath('replay', 'credited');
        $response->assertJsonPath('charge_id', $charge->id);

        $charge->refresh();
        $this->assertSame(Charge::STATUS_PAGO, $charge->status);
        $this->assertNotNull($charge->paid_at);

        $wallet = WalletBalance::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($wallet);
        $this->assertEquals('100.50', (string) $wallet->available_balance);

        $this->assertSame(1, Transacao::query()->where('user_id', $user->id)->where('charge_id', $charge->id)->count());
        $this->assertNotNull(ClientbaseWebhookEvent::query()->where('event_id', 'evt_webhook_unique_1')->value('processed_at'));
    }

    public function test_webhook_mesmo_event_id_e_idempotente(): void
    {
        config(['services.clientbase.webhook_secret' => 'whsec_test']);

        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $charge = Charge::factory()->create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'status' => Charge::STATUS_PENDENTE,
            'amount' => '10.00',
        ]);

        $payload = [
            'id' => 'evt_dup',
            'event' => 'PAYMENT_RECEIVED',
            'metadata' => ['unnicapay_charge_id' => (string) $charge->id],
            'payment' => ['status' => 'RECEIVED'],
        ];
        $headers = ['asaas-access-token' => 'whsec_test'];

        $this->postJson('/api/webhooks/clientbase', $payload, $headers)->assertOk()->assertJsonPath('replay', 'credited');
        $this->postJson('/api/webhooks/clientbase', $payload, $headers)->assertOk()->assertJsonPath('replay', 'duplicate');

        $wallet = WalletBalance::query()->where('user_id', $user->id)->first();
        $this->assertEquals('10.00', (string) $wallet->available_balance);
    }

    public function test_webhook_rejeita_token_invalido(): void
    {
        config(['services.clientbase.webhook_secret' => 'whsec_test']);

        $this->postJson('/api/webhooks/clientbase', [
            'id' => 'evt_x',
            'event' => 'PAYMENT_RECEIVED',
        ], [
            'asaas-access-token' => 'wrong',
        ])->assertStatus(401);
    }

    public function test_webhook_resolve_cobranca_pelo_uuid_do_link(): void
    {
        config(['services.clientbase.webhook_secret' => 'whsec_test']);

        $user = User::factory()->create();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $uuid = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';
        $charge = Charge::factory()->create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'status' => Charge::STATUS_PENDENTE,
            'amount' => '25.00',
            'clientbase_product_link_uuid' => $uuid,
        ]);

        $this->postJson('/api/webhooks/clientbase', [
            'id' => 'evt_by_uuid',
            'event' => 'BILLING_PAID',
            'record' => [
                'uuid' => $uuid,
            ],
        ], [
            'asaas-access-token' => 'whsec_test',
        ])->assertOk()->assertJsonPath('replay', 'credited');

        $charge->refresh();
        $this->assertSame(Charge::STATUS_PAGO, $charge->status);
    }
}
