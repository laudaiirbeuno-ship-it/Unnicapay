<?php

namespace App\Console\Commands;

use App\Models\PaymentSplit;
use App\Services\Finance\FinancialLedgerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReleasePaymentSplitPendingCommand extends Command
{
    protected $signature = 'finance:release-payment-split-pending';

    protected $description = 'Move comissões de split de saldo_pendente para saldo_disponível após o prazo antifraude.';

    public function handle(FinancialLedgerService $ledger): int
    {
        $hours = max(0, (int) config('finance.split_pending_release_hours', 48));
        $cutoff = now()->subHours($hours);

        $count = 0;

        PaymentSplit::query()
            ->whereNull('released_to_available_at')
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById(200, function ($splits) use ($ledger, &$count): void {
                foreach ($splits as $ps) {
                    DB::transaction(function () use ($ledger, $ps, &$count): void {
                        /** @var PaymentSplit $fresh */
                        $fresh = PaymentSplit::query()->whereKey($ps->id)->lockForUpdate()->first();
                        if ($fresh === null || $fresh->released_to_available_at !== null) {
                            return;
                        }

                        $ledger->releaseSplitPendingToAvailable(
                            (int) $fresh->user_id,
                            (string) $fresh->amount,
                            (int) $fresh->id,
                        );

                        $fresh->forceFill(['released_to_available_at' => now()])->save();
                        $count++;
                    });
                }
            });

        if ($count > 0) {
            $this->info('Libertações de split processadas: '.$count);
        }

        return self::SUCCESS;
    }
}
