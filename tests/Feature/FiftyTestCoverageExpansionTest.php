<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Charge;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use App\Models\WalletBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Expansão de cobertura: 50 testes HTTP e integração leve (API v1, painel comerciante, regras de acesso).
 */
final class FiftyTestCoverageExpansionTest extends TestCase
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

    private function superAdminUser(): User
    {
        return User::factory()->create([
            'role_id' => Role::query()->where('name', Role::SUPERADMIN)->value('id'),
            'documentation_submitted_at' => now(),
        ]);
    }

    private function adminRevendaUser(): User
    {
        return User::factory()->create([
            'role_id' => Role::query()->where('name', Role::ADMIN_REVENDA)->value('id'),
            'documentation_submitted_at' => now(),
        ]);
    }

    private function setWalletAvailable(User $user, string $amount): void
    {
        WalletBalance::query()->where('user_id', $user->id)->update(['available_balance' => $amount]);
    }

    // --- API v1: autenticação obrigatória (401) ---

    public function test_01_api_v1_balance_sem_token_retorna_401(): void
    {
        $this->getJson('/api/v1/balance')->assertUnauthorized();
    }

    public function test_02_api_v1_withdraw_sem_token_retorna_401(): void
    {
        $this->postJson('/api/v1/withdraw', [])->assertUnauthorized();
    }

    public function test_03_api_v1_charges_sem_token_retorna_401(): void
    {
        $this->postJson('/api/v1/charges', [])->assertUnauthorized();
    }

    public function test_04_api_v1_splits_sem_token_retorna_401(): void
    {
        $this->getJson('/api/v1/splits')->assertUnauthorized();
    }

    public function test_05_api_v1_simulate_split_sem_token_retorna_401(): void
    {
        $this->postJson('/api/v1/financial/simulate-split', ['amount' => '10'])->assertUnauthorized();
    }

    public function test_06_api_user_sem_token_retorna_401(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_07_api_whatsapp_send_sem_token_retorna_401(): void
    {
        $this->postJson('/api/whatsapp/send', [])->assertUnauthorized();
    }

    // --- API v1: fluxos comerciante ---

    public function test_08_get_balance_retorna_campos_de_carteira(): void
    {
        $user = $this->merchantUser();
        $this->setWalletAvailable($user, '123.45');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/balance')
            ->assertOk()
            ->assertJsonPath('user_id', $user->id)
            ->assertJsonPath('available_balance', '123.45');
    }

    public function test_09_post_withdraw_cria_saque_com_saldo(): void
    {
        config(['services.clientbase.withdrawal_path' => null]);

        $user = $this->merchantUser();
        $this->setWalletAvailable($user, '300.00');

        $account = BankAccount::query()->create([
            'user_id' => $user->id,
            'bank_code' => '001',
            'agency' => '1',
            'account' => '1',
            'account_digit' => '0',
            'account_type' => 'corrente',
            'holder_name' => 'T',
            'holder_document' => '52998224725',
            'pix_key' => 'withdraw-api-test@example.com',
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/withdraw', [
            'valor' => '50.00',
            'bank_account_id' => $account->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.saque_id', fn ($id) => is_int($id) || is_numeric($id))
            ->assertJsonStructure(['data' => ['saque_id', 'liquidar_em'], 'message']);

        $this->assertDatabaseHas('saques', [
            'user_id' => $user->id,
            'bank_account_id' => $account->id,
            'valor' => '50.00',
        ]);
    }

    public function test_10_post_withdraw_valor_abaixo_do_minimo_retorna_422(): void
    {
        $user = $this->merchantUser();
        $this->setWalletAvailable($user, '100.00');
        $account = BankAccount::query()->create([
            'user_id' => $user->id,
            'bank_code' => '001',
            'agency' => '1',
            'account' => '1',
            'account_digit' => '0',
            'account_type' => 'corrente',
            'holder_name' => 'T',
            'holder_document' => '52998224725',
            'pix_key' => 'a@b.com',
        ]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/withdraw', [
            'valor' => '0.50',
            'bank_account_id' => $account->id,
        ])->assertStatus(422);
    }

    public function test_11_post_withdraw_conta_inexistente_retorna_422(): void
    {
        $user = $this->merchantUser();
        $this->setWalletAvailable($user, '100.00');

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/withdraw', [
            'valor' => '10.00',
            'bank_account_id' => 999999,
        ])->assertStatus(422);
    }

    public function test_12_post_withdraw_client_request_id_duplicado_retorna_422(): void
    {
        config(['services.clientbase.withdrawal_path' => null]);

        $user = $this->merchantUser();
        $this->setWalletAvailable($user, '200.00');
        $account = BankAccount::query()->create([
            'user_id' => $user->id,
            'bank_code' => '001',
            'agency' => '1',
            'account' => '1',
            'account_digit' => '0',
            'account_type' => 'corrente',
            'holder_name' => 'T',
            'holder_document' => '52998224725',
            'pix_key' => 'dup@example.com',
        ]);

        $payload = [
            'valor' => '10.00',
            'bank_account_id' => $account->id,
            'client_request_id' => 'idempotency-key-xyz-001',
        ];

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/withdraw', $payload)->assertCreated();
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/withdraw', $payload)->assertStatus(422);
    }

    public function test_13_comerciante_nao_lista_splits_retorna_403(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/splits')->assertForbidden();
    }

    public function test_14_superadmin_lista_splits_retorna_200(): void
    {
        $admin = $this->superAdminUser();
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/splits')->assertOk()->assertJsonStructure(['data']);
    }

    public function test_15_admin_revenda_cria_charge_via_api_retorna_403(): void
    {
        $revenda = $this->adminRevendaUser();
        $crm = Client::factory()->create(['user_id' => $revenda->id]);

        $this->actingAs($revenda, 'sanctum')->postJson('/api/v1/charges', [
            'client_id' => $crm->id,
            'amount' => '10.00',
            'status' => Charge::STATUS_PENDENTE,
            'category' => 'X',
            'issued_at' => now()->toDateString(),
            'due_date' => now()->addDay()->toDateString(),
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
        ])->assertForbidden();
    }

    public function test_16_comerciante_simula_split_retorna_estrutura(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/financial/simulate-split', ['amount' => '99.99'])
            ->assertOk()
            ->assertJsonPath('data.amount', '99.99')
            ->assertJsonStructure(['data' => ['amount', 'splits']]);
    }

    public function test_17_admin_revenda_simula_split_retorna_200(): void
    {
        $revenda = $this->adminRevendaUser();
        $this->actingAs($revenda, 'sanctum')
            ->postJson('/api/v1/financial/simulate-split', ['amount' => '50.00'])
            ->assertOk();
    }

    public function test_18_comerciante_nao_pode_simular_split_para_outro_user(): void
    {
        $a = $this->merchantUser();
        $b = $this->merchantUser();

        $this->actingAs($a, 'sanctum')
            ->postJson('/api/v1/financial/simulate-split', [
                'amount' => '10.00',
                'merchant_user_id' => $b->id,
            ])
            ->assertForbidden();
    }

    public function test_19_simulate_split_valor_invalido_retorna_422(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/financial/simulate-split', ['amount' => '0'])
            ->assertStatus(422);
    }

    public function test_20_get_api_user_com_sanctum_retorna_email(): void
    {
        $user = $this->merchantUser();
        Sanctum::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('email', $user->email);
    }

    // --- Painel web: rotas principais ---

    public function test_21_visitante_acede_dashboard_redireciona_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_22_raiz_redireciona_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_23_comerciante_dashboard_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_24_comerciante_cobrancas_index_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('cobrancas.index'))->assertOk();
    }

    public function test_25_comerciante_cobrancas_create_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('cobrancas.create'))->assertOk();
    }

    public function test_26_comerciante_transacoes_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('transacoes.index'))->assertOk();
    }

    public function test_27_comerciante_saques_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('saques.index'))->assertOk();
    }

    public function test_28_comerciante_clientes_index_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('clientes.index'))->assertOk();
    }

    public function test_29_comerciante_produtos_index_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('produtos.index'))->assertRedirect(route('meus-produtos.index'));
        $this->actingAs($user)->get(route('meus-produtos.index'))->assertOk();
        $this->actingAs($user)->get(route('meus-planos.index'))->assertOk();
        $this->actingAs($user)->get(route('meus-servicos.index'))->assertOk();
    }

    public function test_30_comerciante_parcelamento_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('parcelamento.index'))->assertOk();
    }

    public function test_31_comerciante_carnes_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('carnes.index'))->assertOk();
    }

    public function test_32_comerciante_contas_receber_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('contas-receber.index'))->assertOk();
    }

    public function test_33_comerciante_contas_pagar_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('contas-pagar.index'))->assertOk();
    }

    public function test_34_comerciante_relatorios_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('relatorios.index'))->assertOk();
    }

    public function test_35_comerciante_orcamentos_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('orcamentos.index'))->assertOk();
    }

    public function test_36_comerciante_notas_fiscais_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('notas-fiscais.index'))->assertOk();
    }

    public function test_37_comerciante_assinaturas_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('assinaturas.index'))->assertOk();
    }

    public function test_38_comerciante_inadimplencias_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('inadimplencias.index'))->assertOk();
    }

    public function test_39_comerciante_profile_edit_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('profile.edit'))->assertOk();
    }

    public function test_40_admin_revenda_cobrancas_redireciona_comerciante(): void
    {
        $revenda = $this->adminRevendaUser();
        $this->actingAs($revenda)->get(route('cobrancas.index'))->assertRedirect(route('comerciante.index'));
    }

    public function test_41_admin_revenda_comerciante_index_ok(): void
    {
        $revenda = $this->adminRevendaUser();
        $this->actingAs($revenda)->get(route('comerciante.index'))->assertOk();
    }

    public function test_42_comerciante_financeiro_plataforma_403(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('financeiro.plataforma'))->assertForbidden();
    }

    public function test_43_comerciante_financeiro_rede_403(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('financeiro.rede'))->assertForbidden();
    }

    public function test_44_strict_remote_sync_destroy_falha_api_mantem_cobranca_local(): void
    {
        config([
            'finance.strict_remote_sync' => true,
            'services.clientbase.base_url' => 'https://api.clientbase.test',
            'services.clientbase.master_api_token' => 'jwt-test-strict',
            'services.clientbase.charges_delete_strategy' => 'product_links',
            'services.clientbase.product_links_path' => '/v3/product_links',
            'services.clientbase.charges_delete_on_destroy' => true,
        ]);

        Http::fake([
            'https://api.clientbase.test/v3/product_links/*' => Http::response(['error' => true, 'message' => 'fail'], 500),
        ]);

        $user = $this->merchantUser();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $uuid = 'cccccccc-1111-2222-3333-dddddddddddd';
        $charge = Charge::factory()->create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'status' => Charge::STATUS_PENDENTE,
            'issued_at' => now()->subDays(2)->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
            'clientbase_product_link_uuid' => $uuid,
        ]);

        $this->actingAs($user)->delete(route('cobrancas.destroy', ['cobranca' => $charge]))
            ->assertRedirect(route('cobrancas.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('charges', ['id' => $charge->id]);
    }

    public function test_45_non_strict_remote_destroy_apaga_local_mesmo_com_falha_remota(): void
    {
        config([
            'finance.strict_remote_sync' => false,
            'services.clientbase.base_url' => 'https://api.clientbase.test',
            'services.clientbase.master_api_token' => 'jwt-test-loose',
            'services.clientbase.charges_delete_strategy' => 'product_links',
            'services.clientbase.product_links_path' => '/v3/product_links',
            'services.clientbase.charges_delete_on_destroy' => true,
        ]);

        Http::fake([
            'https://api.clientbase.test/v3/product_links/*' => Http::response(['error' => true], 500),
        ]);

        $user = $this->merchantUser();
        $client = Client::factory()->create(['user_id' => $user->id]);
        $uuid = 'dddddddd-2222-3333-4444-eeeeeeeeeeee';
        $charge = Charge::factory()->create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'status' => Charge::STATUS_PENDENTE,
            'issued_at' => now()->subDays(2)->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
            'clientbase_product_link_uuid' => $uuid,
        ]);

        $this->actingAs($user)->delete(route('cobrancas.destroy', ['cobranca' => $charge]))
            ->assertRedirect(route('cobrancas.index'))
            ->assertSessionHas('warning');

        $this->assertDatabaseMissing('charges', ['id' => $charge->id]);
    }

    public function test_46_wallet_balance_criado_automaticamente_com_user(): void
    {
        $user = $this->merchantUser();
        $this->assertDatabaseHas('wallet_balances', ['user_id' => $user->id]);
    }

    public function test_47_post_charges_json_retorna_id_e_status(): void
    {
        config(['services.clientbase.master_api_token' => null]);

        $user = $this->merchantUser();
        $crm = Client::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/charges', [
                'client_id' => $crm->id,
                'amount' => '77.00',
                'status' => Charge::STATUS_PENDENTE,
                'category' => 'API suite',
                'issued_at' => now()->toDateString(),
                'due_date' => now()->addWeek()->toDateString(),
                'payment_method' => 'PIX',
                'charge_kind' => 'unica',
            ])
            ->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'amount', 'status', 'clientbase_product_link_uuid']]);
    }

    public function test_48_comerciante_contratos_novo_ok(): void
    {
        $user = $this->merchantUser();
        $this->actingAs($user)->get(route('contratos.novo'))->assertOk();
    }

    public function test_49_superadmin_pode_simular_split_para_outro_comerciante(): void
    {
        $merchant = $this->merchantUser();
        $super = $this->superAdminUser();

        $this->actingAs($super, 'sanctum')
            ->postJson('/api/v1/financial/simulate-split', [
                'amount' => '100.00',
                'merchant_user_id' => $merchant->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.amount', '100.00');
    }

    public function test_50_withdraw_resposta_inclui_liquidar_em_iso8601(): void
    {
        config(['services.clientbase.withdrawal_path' => null]);

        $user = $this->merchantUser();
        $this->setWalletAvailable($user, '500.00');
        $account = BankAccount::query()->create([
            'user_id' => $user->id,
            'bank_code' => '001',
            'agency' => '1',
            'account' => '1',
            'account_digit' => '0',
            'account_type' => 'corrente',
            'holder_name' => 'T',
            'holder_document' => '52998224725',
            'pix_key' => 'liq@example.com',
        ]);

        $json = $this->actingAs($user, 'sanctum')->postJson('/api/v1/withdraw', [
            'valor' => '25.00',
            'bank_account_id' => $account->id,
        ])->assertCreated()->json();

        $this->assertArrayHasKey('liquidar_em', $json['data']);
        $this->assertIsString($json['data']['liquidar_em']);
        $this->assertStringContainsString('T', $json['data']['liquidar_em']);
    }
}
