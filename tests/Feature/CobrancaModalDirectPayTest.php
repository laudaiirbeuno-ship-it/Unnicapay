<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Simula o POST do modal «Nova cobrança» (cobranca única + sync ClientBase direct_pay).
 */
final class CobrancaModalDirectPayTest extends TestCase
{
    use RefreshDatabase;

    private function merchantWithPixForClientBase(): User
    {
        return User::factory()->create([
            'documentation_submitted_at' => now(),
            'allow_payment_pix' => true,
            'allow_payment_cartao' => false,
            'allow_payment_boleto' => false,
            'allow_payment_ted' => false,
        ]);
    }

    private function clientBaseDirectPayConfig(): void
    {
        config([
            'services.clientbase.base_url' => 'https://api.clientbase.com.br',
            'services.clientbase.master_api_token' => 'test-jwt-modal-direct-pay',
            'services.clientbase.billings_direct_pay_enabled' => true,
            'services.clientbase.billings_direct_pay_path' => '/v1/billings/direct_pay',
            'services.clientbase.billings_direct_pay_payload_extra' => [],
        ]);
    }

    public function test_modal_store_unica_charge_syncs_direct_pay_without_http_400(): void
    {
        $this->clientBaseDirectPayConfig();

        Http::fake([
            'https://api.clientbase.com.br/v3/customers' => Http::response([
                'error' => false,
                'record' => ['uuid' => 'cccccccc-1111-2222-3333-dddddddddddd'],
            ], 200),
            'https://api.clientbase.com.br/v1/billings/direct_pay' => Http::response([
                'error' => false,
                'record' => [
                    'uuid' => 'bbbbbbbb-1111-2222-3333-eeeeeeeeeeee',
                    'invoice_url' => 'https://checkout.clientbase.test/p/ok',
                ],
            ], 200),
        ]);

        $user = $this->merchantWithPixForClientBase();
        $client = Client::factory()->create([
            'user_id' => $user->id,
            'email' => 'cliente-modal@test.local',
            'phone' => '11987654321',
            'clientbase_uuid' => null,
        ]);

        $issued = now()->toDateString();
        $due = now()->addDays(7)->toDateString();

        $response = $this->actingAs($user)->post(route('cobrancas.store'), [
            'client_id' => $client->id,
            'amount' => '99,90',
            'status' => Charge::STATUS_PENDENTE,
            'category' => 'Teste modal',
            'issued_at' => $issued,
            'due_date' => $due,
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
            'recurrence_frequency' => null,
            'recurrence_total_cycles' => null,
            'sync_clientbase' => '1',
            'return_to' => 'cobrancas.index',
            'serasa_negativation_enabled' => false,
        ]);

        $response->assertRedirect(route('cobrancas.index'));
        $response->assertSessionHas('success');
        $response->assertSessionMissing('error');

        $charge = Charge::query()->where('user_id', $user->id)->latest('id')->first();
        $this->assertNotNull($charge);
        $this->assertSame('99.90', (string) $charge->amount);
        $this->assertNotEmpty($charge->clientbase_checkout_url);
        $this->assertNotEmpty($charge->clientbase_product_link_uuid);

        Http::assertSent(function (\Illuminate\Http\Client\Request $request): bool {
            if ($request->url() !== 'https://api.clientbase.com.br/v1/billings/direct_pay' || $request->method() !== 'POST') {
                return false;
            }
            $data = $request->data();

            return is_array($data)
                && ($data['billing_type'] ?? null) === 'PIX'
                && isset($data['value'])
                && (float) $data['value'] >= 99.89
                && (float) $data['value'] <= 99.91
                && ($data['customer_uuid'] ?? null) === 'cccccccc-1111-2222-3333-dddddddddddd';
        });
    }
}
