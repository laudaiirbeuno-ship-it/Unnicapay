<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Charge;
use App\Models\Role;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Console\Command;

/**
 * Recupera cobranças que ficaram só no Unnicapay (ex.: falha de rede ou cliente CRM ainda sem POST /v3/customers).
 */
class ClientBaseSyncChargesMissingRemoteCommand extends Command
{
    protected $signature = 'clientbase:sync-cobrancas-sem-remoto
        {--user= : ID do comerciante (opcional)}
        {--limit=100 : Máximo de cobranças a processar}';

    protected $description = 'Envia à ClientBase cobranças únicas locais sem UUID remoto (usa JWT MASTER).';

    public function handle(ClientBaseService $clientBase): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $uidOpt = $this->option('user');

        $q = Charge::query()
            ->where('charge_kind', 'unica')
            ->whereNull('clientbase_product_link_uuid')
            ->whereNull('clientbase_payment_uuid')
            ->whereHas('user', fn ($uq) => $uq->whereHas('role', fn ($rq) => $rq->where('name', Role::COMERCIANTE)))
            ->with(['user', 'client']);

        if (is_string($uidOpt) && trim($uidOpt) !== '') {
            $q->where('user_id', (int) $uidOpt);
        }

        $charges = $q->orderByDesc('id')->limit($limit)->get();

        if ($charges->isEmpty()) {
            $this->info('Nenhuma cobrança única encontrada sem referência remota (product link / pagamento).');

            return self::SUCCESS;
        }

        $ok = 0;
        $fail = 0;
        $skipped = 0;

        foreach ($charges as $charge) {
            $merchant = $charge->user;
            if ($merchant === null || ! $merchant->canSyncChargesToClientBase()) {
                $skipped++;

                continue;
            }
            if ($charge->client === null) {
                $this->warn("Cobrança #{$charge->id} sem cliente CRM — ignorada.");
                $skipped++;

                continue;
            }
            try {
                $clientBase->createCustomerRecordIfMissing($merchant, $charge->client);
                $clientBase->syncChargeToClientBaseBillings($merchant, $charge->fresh(['client']));
                $charge->refresh();
                if (filled($charge->clientbase_product_link_uuid) || filled($charge->clientbase_payment_uuid)) {
                    $this->info("Sincronizado cobrança #{$charge->id} (comerciante #{$merchant->id}).");
                    $ok++;
                } else {
                    $this->warn("Cobrança #{$charge->id}: API não devolveu UUID — verifique logs e direct_pay.");
                    $fail++;
                }
            } catch (\Throwable $e) {
                $this->error("Cobrança #{$charge->id}: ".$e->getMessage());
                $fail++;
            }
        }

        $this->newLine();
        $this->table(['Métrica', 'Valor'], [
            ['Sincronizadas', (string) $ok],
            ['Falhas', (string) $fail],
            ['Ignoradas (sem permissão / cliente)', (string) $skipped],
        ]);

        return $fail > 0 ? self::FAILURE : self::SUCCESS;
    }
}
