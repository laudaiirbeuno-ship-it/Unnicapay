<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Simula um cadastro e POST /v3/customers com o JWT MASTER (conta única da plataforma).
 */
class ClientBaseTestSignupCommand extends Command
{
    protected $signature = 'clientbase:test-registo
                            {--merchant= : ID opcional de superadmin para UUID de grupo/predefinições}';

    protected $description = 'Cria um utilizador comerciante de teste e regista-o na ClientBase (POST /v3/customers, conta MASTER).';

    public function handle(ClientBaseService $clientBase): int
    {
        $superAdmin = User::query()
            ->whereHas('role', fn ($q) => $q->where('name', Role::SUPERADMIN))
            ->orderBy('id')
            ->first();

        if ($superAdmin === null || trim((string) ($superAdmin->clientbase_api_token ?? '')) === '') {
            $this->error('Nenhum superadministrador com token ClientBase configurado. Defina o token nas Integrações do seu perfil.');

            return self::FAILURE;
        }

        config()->set('services.clientbase.auto_register_signups', true);

        $merchantOpt = $this->option('merchant');
        if ($merchantOpt !== null && (string) $merchantOpt !== '') {
            $merchant = User::query()->find((int) $merchantOpt);
            if ($merchant !== null && $merchant->isSuperAdmin()) {
                $group = $merchant->resolvedClientBaseCustomerGroupUuid()
                    ?: config('services.clientbase.default_customer_group_uuid');
                if (is_string($group) && $group !== '') {
                    config()->set('services.clientbase.registration_customer_group_uuid', $group);
                }
            }
        }

        $roleId = Role::query()->where('name', Role::COMERCIANTE)->value('id');
        if ($roleId === null) {
            $this->error('Papel COMERCIANTE não encontrado. Execute php artisan migrate.');

            return self::FAILURE;
        }

        $email = 'clientbase-test-registo-'.time().'@unnicapay.test';

        $user = User::query()->create([
            'name' => 'Teste registo ClientBase CLI',
            'email' => $email,
            'password' => Hash::make('TesteRegistoCli!99'),
            'role_id' => $roleId,
            'email_verified_at' => now(),
            'documentation_submitted_at' => now(),
        ]);

        $this->line('Utilizador local criado: #'.$user->id.' — '.$email);

        try {
            $clientBase->registerSignupUser($user->fresh());
        } catch (\Throwable $e) {
            $this->error('API de pagamentos: '.$e->getMessage());

            return self::FAILURE;
        }

        $user->refresh();

        $uuid = $user->clientbase_customer_uuid;
        if ($uuid === null || $uuid === '') {
            $this->warn('Registo local OK, mas clientbase_customer_uuid ficou vazio (ver config / resposta da API).');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Contacto criado na API remota (conta principal).');
        $this->line('UUID do contacto: '.$uuid);
        $this->line('Confirme no painel do parceiro em Clientes / contactos.');

        return self::SUCCESS;
    }
}
