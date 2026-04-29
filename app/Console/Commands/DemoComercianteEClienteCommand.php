<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use App\Services\MerchantDemoChargeService;
use App\Services\PlatformSignupClientMirror;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoComercianteEClienteCommand extends Command
{
    protected $signature = 'demo:comerciante-e-cliente
        {--merchant-email= : E-mail do comerciante (único)}
        {--portal-email= : E-mail de login do cliente portal (único)}
        {--merchant-password=Password1!xx : Palavra-passe do comerciante}
        {--portal-password=Password1!xx : Palavra-passe do login do cliente}';

    protected $description = 'Cria comerciante + cliente CRM + cobrança pendente (PIX); tenta POST na ClientBase (JWT MASTER + env).';

    public function __construct(
        private readonly ClientBaseService $clientBaseService,
        private readonly MerchantDemoChargeService $merchantDemoCharge,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $merchantEmail = $this->option('merchant-email') ?: 'demo-comerciante-'.Str::lower(Str::random(8)).'@example.local';
        $portalEmail = $this->option('portal-email') ?: 'demo-cliente-portal-'.Str::lower(Str::random(8)).'@example.local';

        if (User::query()->where('email', $merchantEmail)->exists()) {
            $this->error('Já existe utilizador com o e-mail do comerciante.');

            return self::FAILURE;
        }
        if (User::query()->where('email', $portalEmail)->exists()) {
            $this->error('Já existe utilizador com o e-mail do portal.');

            return self::FAILURE;
        }

        $comercianteRoleId = Role::query()->where('name', Role::COMERCIANTE)->value('id');
        $clienteFinalRoleId = Role::query()->where('name', Role::CLIENTE_FINAL)->value('id');
        if ($comercianteRoleId === null || $clienteFinalRoleId === null) {
            $this->error('Papéis COMERCIANTE ou CLIENTE_FINAL em falta. Execute php artisan migrate.');

            return self::FAILURE;
        }

        $merchantPassword = (string) $this->option('merchant-password');
        $portalPassword = (string) $this->option('portal-password');

        $merchant = User::create([
            'name' => 'Comerciante Demo',
            'email' => $merchantEmail,
            'password' => Hash::make($merchantPassword),
            'role_id' => (int) $comercianteRoleId,
            'email_verified_at' => now(),
            'phone' => '11987654321',
            'document' => '52998224725',
            'documentation_submitted_at' => now(),
            'allow_payment_pix' => true,
        ]);

        $merchant->company()->firstOrCreate(
            ['user_id' => $merchant->id],
            [
                'name' => 'Empresa Demo Ltda',
                'cnpj' => '11222333000181',
                'address' => 'Rua Demo, 100',
                'city' => 'São Paulo',
                'state' => 'SP',
            ]
        );

        PlatformSignupClientMirror::attachMerchantSignupToSuperadminClients($merchant->fresh());

        $merchantFresh = $merchant->fresh();
        try {
            $this->clientBaseService->registerSignupUser($merchantFresh);
            $this->clientBaseService->refreshCustomerRecordSnapshot($merchantFresh->fresh());
        } catch (\Throwable $e) {
            $this->warn('ClientBase (comerciante / POST customers): '.$e->getMessage());
        }

        $clientName = 'Cliente CRM Demo';

        $client = DB::transaction(function () use ($merchant, $clienteFinalRoleId, $portalEmail, $portalPassword, $clientName): Client {
            $portalUser = User::create([
                'name' => $clientName,
                'email' => $portalEmail,
                'password' => Hash::make($portalPassword),
                'role_id' => (int) $clienteFinalRoleId,
                'managed_by_user_id' => $merchant->id,
                'email_verified_at' => now(),
            ]);

            return Client::query()->create([
                'user_id' => $merchant->id,
                'portal_user_id' => $portalUser->id,
                'name' => $clientName,
                'email' => $portalEmail,
                'phone' => '21999887766',
                'document' => '52998224725',
                'street' => 'Avenida Atlântica',
                'number' => '1000',
                'neighborhood' => 'Copacabana',
                'city' => 'Rio de Janeiro',
                'state' => 'RJ',
                'zip_code' => '22021000',
            ]);
        });

        try {
            $this->clientBaseService->createCustomerRecordIfMissing($merchant->fresh(), $client->fresh());
        } catch (\Throwable $e) {
            $this->warn('ClientBase (cliente CRM / POST customers): '.$e->getMessage());
        }

        $merchant->refresh();
        $client->refresh();

        $charge = null;
        try {
            $charge = $this->merchantDemoCharge->createPendingPixCharge(
                $merchant,
                $client,
                '150.00',
                'Cobrança demo (novo comerciante)'
            );
        } catch (\Throwable $e) {
            $this->warn('Cobrança demo: '.$e->getMessage());
        }

        $this->info('Comerciante, cliente e cobrança de demo criados.');
        $rows = [
            ['Comerciante ID', (string) $merchant->id],
            ['Comerciante e-mail', $merchantEmail],
            ['Comerciante palavra-passe', $merchantPassword],
            ['User clientbase_customer_uuid', $merchant->clientbase_customer_uuid ?: '—'],
            ['Cliente CRM ID', (string) $client->id],
            ['Client clientbase_uuid', $client->clientbase_uuid ?: '—'],
            ['Portal e-mail', $portalEmail],
            ['Portal palavra-passe', $portalPassword],
        ];
        if ($charge !== null) {
            $rows[] = ['Cobrança ID', (string) $charge->id];
            $rows[] = ['Cobrança valor', (string) $charge->amount];
            $rows[] = ['Cobrança vencimento', $charge->due_date?->toDateString() ?? '—'];
        }
        $this->table(['Campo', 'Valor'], $rows);

        return self::SUCCESS;
    }
}
