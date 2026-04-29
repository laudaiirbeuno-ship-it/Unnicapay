<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\MerchantDemoChargeService;
use Illuminate\Console\Command;

class DemoCobrancaParaClienteComercianteCommand extends Command
{
    protected $signature = 'demo:cobranca-para-cliente
        {--merchant-email= : E-mail do comerciante (opcional: último comerciante com cliente CRM)}
        {--client-id= : ID do cliente CRM (opcional)}
        {--amount=150.00 : Valor da cobrança}';

    protected $description = 'Cria uma cobrança pendente (PIX) para um cliente do comerciante (espelho em contas a receber).';

    public function __construct(
        private readonly MerchantDemoChargeService $merchantDemoCharge,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $email = $this->option('merchant-email');
        $merchant = null;
        if (is_string($email) && trim($email) !== '') {
            $merchant = User::query()->where('email', trim($email))->first();
        } else {
            $merchant = User::query()
                ->whereHas('role', fn ($q) => $q->where('name', Role::COMERCIANTE))
                ->whereNull('managed_by_user_id')
                ->whereHas('clients')
                ->orderByDesc('id')
                ->first();
        }

        if ($merchant === null || ! $merchant->isComerciante()) {
            $this->error('Comerciante não encontrado. Use --merchant-email= ou crie um com demo:comerciante-e-cliente.');

            return self::FAILURE;
        }

        $clientId = $this->option('client-id');
        $client = null;
        if ($clientId !== null && (string) $clientId !== '') {
            $client = $merchant->clients()->whereKey((int) $clientId)->first();
        } else {
            $client = $this->merchantDemoCharge->resolveDefaultClientForMerchant($merchant);
        }

        if ($client === null) {
            $this->error('Nenhum cliente CRM para este comerciante.');

            return self::FAILURE;
        }

        $amount = (string) $this->option('amount');

        try {
            $charge = $this->merchantDemoCharge->createPendingPixCharge(
                $merchant->fresh(),
                $client,
                $amount,
                'Cobrança demo (comando artisan)'
            );
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Cobrança criada.');
        $this->table(
            ['Campo', 'Valor'],
            [
                ['Comerciante', $merchant->email.' (#'.$merchant->id.')'],
                ['Cliente CRM', $client->name.' (#'.$client->id.')'],
                ['Cobrança ID', (string) $charge->id],
                ['Valor', (string) $charge->amount],
                ['Vencimento', $charge->due_date?->toDateString() ?? '—'],
                ['Status', $charge->status],
            ]
        );

        return self::SUCCESS;
    }
}
