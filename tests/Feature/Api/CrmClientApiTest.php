<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CrmClientApiTest extends TestCase
{
    use RefreshDatabase;

    private function merchantUser(): User
    {
        return User::factory()->create([
            'role_id' => Role::query()->where('name', Role::COMERCIANTE)->value('id'),
            'documentation_submitted_at' => now(),
            'allow_payment_pix' => true,
            'allow_payment_boleto' => true,
            'allow_payment_cartao' => true,
        ]);
    }

    private function clienteFinalRoleId(): int
    {
        return (int) Role::query()->where('name', Role::CLIENTE_FINAL)->value('id');
    }

    private function validPayload(string $portalEmail): array
    {
        return [
            'name' => 'Contacto API Test',
            'email' => 'contato@empresa-api.test',
            'phone' => '21987654321',
            'document' => '52998224725',
            'role_id' => $this->clienteFinalRoleId(),
            'portal_email' => $portalEmail,
            'password' => 'Password1!xx',
            'password_confirmation' => 'Password1!xx',
        ];
    }

    public function test_post_clients_sem_jwt_master_cria_apenas_local_201(): void
    {
        config(['services.clientbase.master_api_token' => null]);

        $user = $this->merchantUser();
        $email = 'portal-'.uniqid('', true).'@example.com';

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload($email));

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Contacto API Test');

        $this->assertDatabaseHas('clients', [
            'user_id' => $user->id,
            'name' => 'Contacto API Test',
        ]);
    }

    public function test_post_clients_com_clientbase_fake_preenche_clientbase_uuid(): void
    {
        config([
            'services.clientbase.base_url' => 'https://api.clientbase.test',
            'services.clientbase.master_api_token' => 'jwt-crm-test',
        ]);

        Http::fake([
            'https://api.clientbase.test/v3/customers' => Http::response([
                'error' => false,
                'record' => ['uuid' => 'bbbbbbbb-1111-2222-3333-cccccccccccc'],
            ], 200),
        ]);

        $user = $this->merchantUser();
        $email = 'portal-'.uniqid('', true).'@example.com';

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload($email))
            ->assertCreated()
            ->assertJsonPath('data.clientbase_uuid', 'bbbbbbbb-1111-2222-3333-cccccccccccc');

        Http::assertSent(function (\Illuminate\Http\Client\Request $request): bool {
            return str_contains($request->url(), '/v3/customers')
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer jwt-crm-test');
        });
    }

    public function test_post_clients_falha_remota_retorna_503_e_nao_persiste_cliente(): void
    {
        config([
            'services.clientbase.base_url' => 'https://api.clientbase.test',
            'services.clientbase.master_api_token' => 'jwt-crm-test',
        ]);

        Http::fake([
            'https://api.clientbase.test/v3/customers' => Http::response(['error' => true, 'message' => 'fail'], 500),
        ]);

        $user = $this->merchantUser();
        $email = 'portal-'.uniqid('', true).'@example.com';

        $before = Client::query()->count();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload($email));

        $response->assertStatus(503)
            ->assertJsonPath('error', 'financial_service_unavailable');

        $this->assertSame($before, Client::query()->count());
    }
}
