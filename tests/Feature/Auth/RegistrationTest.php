<?php

namespace Tests\Feature\Auth;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Telefone', false);
        $response->assertSee('CPF ou CNPJ', false);
    }

    public function test_new_users_can_register(): void
    {
        $superadmin = User::factory()->create([
            'email' => 'platform-superadmin@example.test',
            'role_id' => Role::query()->where('name', Role::SUPERADMIN)->value('id'),
            'documentation_submitted_at' => now(),
        ]);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '11 98765-4321',
            'document' => '52998224725',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('profile.edit', ['tab' => 'dados'], absolute: false));

        $registered = User::query()->where('email', 'test@example.com')->first();
        $this->assertNotNull($registered);
        $this->assertTrue($registered->hasRole(Role::COMERCIANTE), 'O registo público deve criar conta de comerciante.');
        $client = Client::query()->where('portal_user_id', $registered->id)->first();
        $this->assertNotNull($client);
        $this->assertSame($superadmin->id, $client->user_id);

        $this->assertTrue(
            Client::query()->where('user_id', $registered->id)->exists(),
            'O comerciante deve ter um cliente CRM próprio para criar cobranças.'
        );
    }

    public function test_registration_syncs_customer_to_clientbase_when_env_configured(): void
    {
        config([
            'services.clientbase.base_url' => 'https://api.clientbase.com.br',
            'services.clientbase.auto_register_signups' => true,
            // phpunit.xml define CLIENTBASE_AUTO_REGISTER_SIGNUPS=false; merchant_customer_post_on_signup herda disso.
            'services.clientbase.merchant_customer_post_on_signup' => true,
            'services.clientbase.registration_api_token' => 'test-jwt-for-http-fake',
        ]);

        Http::fake([
            'https://api.clientbase.com.br/v3/customers' => Http::response([
                'error' => false,
                'record' => ['uuid' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee'],
            ], 200),
        ]);

        $email = 'prod-flow-'.uniqid('', true).'@example.com';

        $response = $this->post('/register', [
            'name' => 'Utilizador produção teste',
            'email' => $email,
            'phone' => '21987654321',
            'document' => '52998224725',
            'password' => 'Password1!xx',
            'password_confirmation' => 'Password1!xx',
        ]);

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect(route('profile.edit', ['tab' => 'dados'], absolute: false));
        $this->assertAuthenticated();

        $user = User::query()->where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole(Role::COMERCIANTE));
        $this->assertSame('aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee', $user->clientbase_customer_uuid);

        Http::assertSent(function (\Illuminate\Http\Client\Request $request): bool {
            return str_contains($request->url(), '/v3/customers')
                && $request->hasHeader('Authorization', 'Bearer test-jwt-for-http-fake');
        });
    }
}
