<?php

namespace Tests\Feature\Api;

use App\Models\Charge;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private function comercianteComCliente(): array
    {
        $user = User::factory()->create([
            'role_id' => Role::query()->where('name', Role::COMERCIANTE)->value('id'),
            'documentation_submitted_at' => now(),
            'allow_payment_pix' => true,
            'allow_payment_boleto' => true,
            'allow_payment_cartao' => true,
        ]);

        $client = Client::factory()->create(['user_id' => $user->id]);

        return [$user, $client];
    }

    public function test_post_charges_via_api_json_sem_integracao_remota_cria_cobranca(): void
    {
        config(['services.clientbase.master_api_token' => null]);

        [$user, $crmClient] = $this->comercianteComCliente();

        $payload = [
            'client_id' => $crmClient->id,
            'amount' => '150.00',
            'status' => Charge::STATUS_PENDENTE,
            'category' => 'Teste API',
            'issued_at' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/charges', $payload);

        $response->assertCreated();
        $this->assertNotNull($response->json('data.id'));

        $this->assertDatabaseHas('charges', [
            'user_id' => $user->id,
            'client_id' => $crmClient->id,
        ]);
    }

    public function test_get_balance_retorna_apenas_carteira_do_utilizador(): void
    {
        [$user] = $this->comercianteComCliente();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/balance');

        $response->assertOk()
            ->assertJsonPath('user_id', $user->id);
    }

    public function test_post_payments_informa_que_liquidacao_e_via_clientbase(): void
    {
        $response = $this->postJson('/api/v1/payments', []);

        $response->assertStatus(422)
            ->assertJsonPath('error', 'payments_via_clientbase_only');
    }

    public function test_get_splits_exige_superadmin_ou_admin_revenda(): void
    {
        [$user] = $this->comercianteComCliente();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/splits')
            ->assertForbidden();
    }

    public function test_superadmin_pode_listar_splits_via_api(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::query()->where('name', Role::SUPERADMIN)->value('id'),
            'documentation_submitted_at' => now(),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/splits')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_post_financial_simulate_split_retorna_estrutura(): void
    {
        [$user] = $this->comercianteComCliente();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/financial/simulate-split', ['amount' => '100.00'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['amount', 'splits']]);
    }
}
