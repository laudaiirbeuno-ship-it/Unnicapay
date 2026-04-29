<?php

namespace App\Http\Controllers;

use App\Models\Saque;
use App\Models\Transacao;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Finance\FinancialLedgerService;
use App\Services\Finance\WithdrawalDispatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Aprovação de saques — apenas superadmin. Nunca transfere saldo de terceiros para si.
 */
final class WithdrawalApprovalController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $saques = Saque::query()
            ->where('approval_status', Saque::APPROVAL_PENDENTE)
            ->with(['user:id,name,email', 'bankAccount'])
            ->orderByDesc('solicitado_em')
            ->paginate(20);

        return view('financeiro.saques-aprovacao', ['saques' => $saques]);
    }

    public function approve(
        Request $request,
        Saque $saque,
        WithdrawalDispatchService $dispatcher,
    ): RedirectResponse {
        $admin = $request->user();
        abort_unless($admin instanceof User && $admin->isSuperAdmin(), 403);

        if ($saque->approval_status !== Saque::APPROVAL_PENDENTE) {
            return redirect()->route('financeiro.saques-aprovacao.index')
                ->with('error', 'Este pedido já foi tratado.');
        }

        $saque->forceFill([
            'approval_status' => Saque::APPROVAL_APROVADO,
            'approved_at' => now(),
            'approved_by_user_id' => $admin->id,
        ])->save();

        AuditLogger::log('finance.withdrawal_approved', $saque, [
            'beneficiary_user_id' => $saque->user_id,
            'valor' => (string) $saque->valor,
        ]);

        $r = ['dispatched' => false];
        try {
            $r = $dispatcher->dispatchIfEligible($saque->fresh());
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('financeiro.saques-aprovacao.index')
                ->with('warning', 'Saque #'.$saque->id.' aprovado, mas o envio automático falhou: '.$e->getMessage());
        }

        if (($r['dispatched'] ?? false) === true) {
            return redirect()->route('financeiro.saques-aprovacao.index')
                ->with('success', 'Saque #'.$saque->id.' aprovado e enviado para liquidação.');
        }

        return redirect()->route('financeiro.saques-aprovacao.index')
            ->with('success', 'Saque #'.$saque->id.' aprovado. Será enviado após o período de espera ou processamento manual.');
    }

    public function reject(
        Request $request,
        Saque $saque,
        FinancialLedgerService $ledger,
    ): RedirectResponse {
        $admin = $request->user();
        abort_unless($admin instanceof User && $admin->isSuperAdmin(), 403);

        $request->validate([
            'motivo' => ['nullable', 'string', 'max:500'],
        ]);

        if ($saque->approval_status !== Saque::APPROVAL_PENDENTE) {
            return redirect()->route('financeiro.saques-aprovacao.index')
                ->with('error', 'Este pedido já foi tratado.');
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($saque, $ledger, $admin, $request): void {
                $ledger->releaseWithdrawalReserve(
                    (int) $saque->user_id,
                    (string) $saque->valor,
                    (int) $saque->id
                );

                Transacao::query()
                    ->where('saque_id', $saque->id)
                    ->where('status', Transacao::STATUS_PENDENTE)
                    ->update(['status' => Transacao::STATUS_CANCELADA]);

                $saque->forceFill([
                    'approval_status' => Saque::APPROVAL_RECUSADO,
                    'status' => Saque::STATUS_RECUSADO,
                    'rejected_at' => now(),
                    'rejected_by_user_id' => $admin->id,
                    'rejection_reason' => $request->input('motivo'),
                ])->save();
            });
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('financeiro.saques-aprovacao.index')
                ->with('error', 'Falha ao recusar: '.$e->getMessage());
        }

        AuditLogger::log('finance.withdrawal_rejected', $saque, [
            'beneficiary_user_id' => $saque->user_id,
        ]);

        return redirect()->route('financeiro.saques-aprovacao.index')
            ->with('success', 'Saque #'.$saque->id.' recusado e saldo libertado.');
    }
}
