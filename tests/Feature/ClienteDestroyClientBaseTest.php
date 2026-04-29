<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ClienteDestroyClientBaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_destroy_sends_delete_to_clientbase_when_uuid_and_master_configured(): void
    {
        $uuid = 'cccccccc-dddd-eeee-ffff-111111111111';

        config([
            'services.clientbase.base_url' => 'https://api.clientbase.com.br',
            'services.clientbase.master_api_token' => 'test-jwt-delete-customer',
            'services.clientbase.customers_delete_on_destroy' => true,
        ]);

        Http::fake([
            'https://api.clientbase.com.br/v3/customers/'.$uuid => Http::response(['error' => false], 200),
        ]);

        $user = User::factory()->create();
        $client = Client::factory()->create([
            'user_id' => $user->id,
            'clientbase_uuid' => $uuid,
        ]);

        $response = $this->actingAs($user)->delete(route('clientes.destroy', ['cliente' => $client]));

        $response->assertRedirect(route('clientes.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('clients', ['id' => $client->id]);

        Http::assertSent(function (\Illuminate\Http\Client\Request $request) use ($uuid): bool {
            return $request->method() === 'DELETE'
                && str_contains($request->url(), '/v3/customers/'.$uuid)
                && $request->hasHeader('Authorization', 'Bearer test-jwt-delete-customer');
        });
    }

    public function test_destroy_skips_remote_when_no_clientbase_uuid(): void
    {
        config([
            'services.clientbase.base_url' => 'https://api.clientbase.com.br',
            'services.clientbase.master_api_token' => 'test-jwt-delete-customer',
        ]);

        Http::fake();

        $user = User::factory()->create();
        $client = Client::factory()->create([
            'user_id' => $user->id,
            'clientbase_uuid' => null,
        ]);

        $this->actingAs($user)->delete(route('clientes.destroy', ['cliente' => $client]));

        Http::assertNothingSent();
    }

    public function test_update_sends_patch_to_clientbase_when_uuid_and_master_configured(): void
    {
        $uuid = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';

        config([
            'services.clientbase.base_url' => 'https://api.clientbase.com.br',
            'services.clientbase.master_api_token' => 'test-jwt-patch-customer',
            'services.clientbase.customers_sync_on_update' => true,
        ]);

        Http::fake([
            'https://api.clientbase.com.br/v3/customers/'.$uuid => Http::response(['error' => false], 200),
        ]);

        $user = User::factory()->create();
        $client = Client::factory()->create([
            'user_id' => $user->id,
            'clientbase_uuid' => $uuid,
            'name' => 'Nome Antigo',
            'email' => 'crm@example.test',
            'phone' => '11 98888-7777',
        ]);

        $response = $this->actingAs($user)->put(route('clientes.update', ['cliente' => $client]), [
            'name' => 'Nome Novo',
            'document' => $client->document,
            'phone' => '21 97777-6666',
            'email' => 'crm-novo@example.test',
            'street' => 'Rua Teste',
            'number' => '100',
            'complement' => '',
            'neighborhood' => 'Centro',
            'city' => 'São Paulo',
            'state' => 'SP',
            'zip_code' => '01310-100',
        ]);

        $response->assertRedirect(route('clientes.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'name' => 'Nome Novo',
            'email' => 'crm-novo@example.test',
        ]);

        Http::assertSent(function (\Illuminate\Http\Client\Request $request) use ($uuid): bool {
            if ($request->method() !== 'PATCH' || ! str_contains($request->url(), '/v3/customers/'.$uuid)) {
                return false;
            }

            if (! $request->hasHeader('Authorization', 'Bearer test-jwt-patch-customer')) {
                return false;
            }

            $data = $request->data();
            $name = is_array($data) ? ($data['name'] ?? null) : null;

            return $name === 'Nome Novo';
        });
    }
}
