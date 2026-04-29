<?php

namespace App\Console\Commands;

use App\Models\Charge;
use App\Services\ChargeRecoveryNotifier;
use Illuminate\Console\Command;

class ProcessCollectionRulerCommand extends Command
{
    protected $signature = 'cobrancas:processar-regua';

    protected $description = 'Envia mensagens da régua de cobrança (inadimplência) pelos canais habilitados';

    public function handle(ChargeRecoveryNotifier $notifier): int
    {
        $sent = 0;

        Charge::query()
            ->where('status', '!=', Charge::STATUS_PAGO)
            ->where(function ($q): void {
                $q->where('status', Charge::STATUS_VENCIDO)
                    ->orWhere(function ($q2): void {
                        $q2->where('status', Charge::STATUS_PENDENTE)
                            ->whereDate('due_date', '<', now()->toDateString());
                    });
            })
            ->with(['user.company', 'client'])
            ->orderBy('id')
            ->chunkById(100, function ($charges) use ($notifier, &$sent): void {
                foreach ($charges as $charge) {
                    if ($notifier->processChargeIfDue($charge)) {
                        $sent++;
                    }
                }
            });

        $this->info("Disparos da régua processados: {$sent}");

        return self::SUCCESS;
    }
}
