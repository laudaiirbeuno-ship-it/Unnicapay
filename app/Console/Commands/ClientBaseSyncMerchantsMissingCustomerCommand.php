<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Console\Command;

class ClientBaseSyncMerchantsMissingCustomerCommand extends Command
{
    protected $signature = 'clientbase:sync-comerciantes-sem-customer
        {--dry-run : Apenas listar quem seria sincronizado}';

    protected $description = 'Para cada comerciante sem clientbase_customer_uuid, tenta POST /customers na ClientBase (JWT MASTER + grupo).';

    public function __construct(
        private readonly ClientBaseService $clientBaseService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $dry = $this->option('dry-run');

        $users = User::query()
            ->whereNull('managed_by_user_id')
            ->whereNull('clientbase_customer_uuid')
            ->whereHas('role', fn ($q) => $q->where('name', Role::COMERCIANTE))
            ->orderBy('id')
            ->get();

        if ($users->isEmpty()) {
            $this->info('Nenhum comerciante pendente de UUID na ClientBase.');

            return self::SUCCESS;
        }

        $this->info('Comerciantes sem customer na ClientBase: '.$users->count());

        foreach ($users as $user) {
            $this->line("#{$user->id} {$user->email}");
            if ($dry) {
                continue;
            }
            try {
                $this->clientBaseService->registerSignupUser($user->fresh());
                $user->refresh();
                if (filled($user->clientbase_customer_uuid)) {
                    $this->info('  → UUID: '.$user->clientbase_customer_uuid);
                } else {
                    $this->warn('  → Sem UUID (ver logs: token, grupo, CLIENTBASE_CUSTOMERS_PATH).');
                }
            } catch (\Throwable $e) {
                $this->error('  → '.$e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
