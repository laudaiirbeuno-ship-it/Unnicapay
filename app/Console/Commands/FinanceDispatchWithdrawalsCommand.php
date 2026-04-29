<?php

namespace App\Console\Commands;

use App\Models\Saque;
use App\Services\Finance\WithdrawalDispatchService;
use Illuminate\Console\Command;

class FinanceDispatchWithdrawalsCommand extends Command
{
    protected $signature = 'finance:dispatch-withdrawals';

    protected $description = 'Envia saques aprovados e fora do período de espera para a API de liquidação (ClientBase).';

    public function handle(WithdrawalDispatchService $dispatcher): int
    {
        $q = Saque::query()
            ->where('approval_status', Saque::APPROVAL_APROVADO)
            ->where('status', Saque::STATUS_SOLICITADO)
            ->where(function ($w): void {
                $w->whereNull('liquidar_em')->orWhere('liquidar_em', '<=', now());
            });

        $n = 0;
        foreach ($q->cursor() as $saque) {
            $r = $dispatcher->dispatchIfEligible($saque);
            if (($r['dispatched'] ?? false) === true) {
                $n++;
                $this->line('Saque #'.$saque->id.' enviado.');
            }
        }

        $this->info('Processados envios: '.$n);

        return self::SUCCESS;
    }
}
