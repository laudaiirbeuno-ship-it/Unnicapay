<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Finance\FinancialLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Ajuste de saldo via ledger — apenas superadmin. Nunca edita linhas antigas.
 */
final class FinancialAdjustmentController extends Controller
{
    public function store(Request $request, FinancialLedgerService $ledger): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin instanceof User && $admin->isSuperAdmin(), 403);

        $data = $request->validate([
            'target_user_id' => ['required', 'integer', 'exists:users,id'],
            'valor' => ['required', 'numeric', 'not_in:0'],
            'motivo' => ['required', 'string', 'max:500'],
        ]);

        $targetId = (int) $data['target_user_id'];

        try {
            $ledger->postAdminAdjustment(
                $targetId,
                (string) $data['valor'],
                (int) $admin->id,
                ['motivo' => $data['motivo']],
            );
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('financeiro.plataforma')
                ->with('error', $e->getMessage());
        }

        AuditLogger::log('finance.admin_balance_adjustment', $admin, [
            'target_user_id' => $targetId,
            'valor' => (string) $data['valor'],
            'motivo' => $data['motivo'],
        ]);

        return redirect()->route('financeiro.plataforma')
            ->with('success', 'Lançamento contabilístico registado.');
    }
}
