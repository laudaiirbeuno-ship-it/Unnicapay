<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CobrancaClientBaseSyncTest extends TestCase
{
    use RefreshDatabase;

    private function merchantWithPix(): User
    {
        return User::factory()->create([
            'documentation_submitted_at' => now(),
            'allow_payment_pix' => true,
            'allow_payment_cartao' => false,
            'allow_payment_boleto' => false,
            'allow_payment_ted' => false,
        ]);
    }

    private function clientBaseHttpConfig(): void
    {
        config([
            'services.clientbase.base_url' => 'https://api.clientbase.com.br',
            'services.clientbase.master_api_token' => 'test-jwt-cobranca-sync',
        ]);
    }

    public function test_destroy_sends_delete_to_product_links_when_strategy_product_links(): void
    {
        $this->clientBaseHttpConfig();
        config(['services.clientbase.charges_delete_strategy' => 'product_links']);

        $uuid = 'bbbbbbbb-1111-2222-3333-cccccccccccc';
        Http::fake([
            'https://api.clientbase.com.br/v3/product_links/'.$uuid => Http::response(['error' => false], 200),
        ]);

        $user = $this->merchantWithPix();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $charge = Charge::factory()->create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'status' => Charge::STATUS_PENDENTE,
            'issued_at' => now()->subDays(5)->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
            'clientbase_product_link_uuid' => $uuid,
        ]);

        $this->actingAs($user)->delete(route('cobrancas.destroy', ['cobranca' => $charge]));

        $this->assertDatabaseMissing('charges', ['id' => $charge->id]);

        Http::assertSent(function (\Illuminate\Http\Client\Request $request) use ($uuid): bool {
            return $request->method() === 'DELETE'
                && str_contains($request->url(), '/v3/product_links/'.$uuid)
                && $request->hasHeader('Authorization', 'Bearer test-jwt-cobranca-sync');
        });
    }

    public function test_update_to_pago_posts_manual_receive_when_configured(): void
    {
        $this->clientBaseHttpConfig();

        $uuid = 'aaaaaaaa-2222-3333-4444-555555555555';
        Http::fake([
            'https://api.clientbase.com.br/v1/billings/'.$uuid.'/receive_in_cash' => Http::response(['error' => false], 200),
        ]);

        $user = $this->merchantWithPix();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $charge = Charge::factory()->create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'status' => Charge::STATUS_PENDENTE,
            'issued_at' => now()->subDays(3)->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
            'amount' => 150.50,
            'clientbase_product_link_uuid' => $uuid,
        ]);

        $response = $this->actingAs($user)->put(route('cobrancas.update', ['cobranca' => $charge]), [
            'client_id' => $client->id,
            'amount' => '150.50',
            'status' => Charge::STATUS_PAGO,
            'category' => 'Teste',
            'issued_at' => $charge->issued_at->toDateString(),
            'due_date' => $charge->due_date->toDateString(),
            'paid_at' => now()->toDateString(),
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
            'serasa_negativation_enabled' => false,
        ]);

        $response->assertRedirect(route('cobrancas.index'));
        $response->assertSessionHas('success');

        Http::assertSent(function (\Illuminate\Http\Client\Request $request) use ($uuid): bool {
            if ($request->method() !== 'POST' || ! str_contains($request->url(), '/v1/billings/'.$uuid.'/receive_in_cash')) {
                return false;
            }
            $data = $request->data();

            return is_array($data)
                && ($data['value'] ?? null) == 150.5
                && isset($data['payment_date'])
                && ($data['direct_type'] ?? '') === 'pix';
        });
    }

    public function test_marcar_como_paga_posts_manual_liquidation_to_clientbase(): void
    {
        $this->clientBaseHttpConfig();

        $billingUuid = 'd5f0ce68-6de0-4e15-a55a-395b0a3520dc';
        Http::fake([
            'https://api.clientbase.com.br/*' => Http::response(['error' => false, 'message' => 'ok'], 200),
        ]);

        $user = $this->merchantWithPix();
        $client = Client::factory()->create([
            'user_id' => $user->id,
            'clientbase_uuid' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
        ]);
        $charge = Charge::factory()->create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'status' => Charge::STATUS_PENDENTE,
            'issued_at' => now()->subDays(3)->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
            'amount' => 319.90,
            'clientbase_product_link_uuid' => $billingUuid,
        ]);

        $response = $this->actingAs($user)
            ->from(route('cobrancas.index'))
            ->post(route('cobrancas.marcar-paga', ['cobranca' => $charge]), [
                'amount_paid' => '319.90',
                'date_paid' => '2026-04-12',
                'direct_type' => 'pix',
                'comment' => 'Teste integração',
            ]);

        $response->assertRedirect(route('cobrancas.index'));
        $response->assertSessionHas('success');

        $fresh = Charge::query()->findOrFail($charge->id);
        $this->assertSame(Charge::STATUS_PAGO, $fresh->status);

        Http::assertSent(function (\Illuminate\Http\Client\Request $request) use ($billingUuid): bool {
            if ($request->method() !== 'POST') {
                return false;
            }
            if (! str_contains($request->url(), '/v1/billings/'.$billingUuid.'/receive_in_cash')) {
                return false;
            }
            $data = $request->data();

            return is_array($data)
                && (float) ($data['value'] ?? 0) === 319.9
                && ($data['payment_date'] ?? '') === '2026-04-12'
                && ($data['direct_type'] ?? '') === 'pix';
        });
    }
}
