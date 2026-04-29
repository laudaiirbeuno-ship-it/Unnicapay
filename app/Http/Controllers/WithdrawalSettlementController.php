<?php

namespace App\Http\Controllers;

use App\Models\Saque;
use App\Models\Transacao;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Finance\FinancialLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Conclusão manual do saque (carteira bloqueada → saída definitiva).
 * Usar quando a transferência externa foi confirmada.
 */
final class WithdrawalSettlementController extends Controller
{
    public function complete(
        Request $request,
        Saque $saque,
        FinancialLedgerService $ledger,
    ): RedirectResponse {
        $admin = $request->user();
        abort_unless($admin instanceof User && $admin->isSuperAdmin(), 403);

        if ($saque->status !== Saque::STATUS_PROCESSANDO) {
            return redirect()->route('financeiro.plataforma')
                ->with('error', 'Saque não está em processamento.');
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($saque, $ledger): void {
                /** @var Saque $locked */
                $locked = Saque::query()->whereKey($saque->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== Saque::STATUS_PROCESSANDO) {
                    throw new \RuntimeException('Estado alterado.');
                }

                $ledger->finalizeWithdrawalPayout(
                    (int) $locked->user_id,
                    (string) $locked->valor,
                    (int) $locked->id
                );

                Transacao::query()
                    ->where('saque_id', $locked->id)
                    ->where('categoria', Transacao::CAT_SAQUE)
                    ->where('tipo', Transacao::TIPO_SAIDA)
                    ->update([
                        'status' => Transacao::STATUS_CONCLUIDA,
                        'ocorrido_em' => now(),
                    ]);

                $locked->forceFill([
                    'status' => Saque::STATUS_CONCLUIDO,
                    'concluido_em' => now(),
                ])->save();
            });
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('financeiro.plataforma')
                ->with('error', $e->getMessage());
        }

        AuditLogger::log('finance.withdrawal_completed', $saque, [
            'beneficiary_user_id' => $saque->user_id,
        ]);

        return redirect()->route('financeiro.plataforma')
            ->with('success', 'Saque #'.$saque->id.' marcado como concluído.');
    }
}
