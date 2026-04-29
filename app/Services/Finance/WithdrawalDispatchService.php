<?php

namespace App\Services\Finance;

use App\Models\Saque;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ClientBase\ClientBaseWithdrawalService;
use Illuminate\Support\Facades\DB;

/**
 * Envia pedidos de saque aprovados à ClientBase (JWT MASTER) após prazo de liquidação.
 */
final class WithdrawalDispatchService
{
    public function __construct(
        private readonly ClientBaseWithdrawalService $withdrawals,
    ) {}

    /**
     * @return array{ok: bool, reason?: string, dispatched?: bool}
     */
    public function dispatchIfEligible(Saque $saque): array
    {
        if ($saque->approval_status !== Saque::APPROVAL_APROVADO) {
            return ['ok' => false, 'reason' => 'not_approved'];
        }

        if ($saque->status !== Saque::STATUS_SOLICITADO) {
            return ['ok' => false, 'reason' => 'wrong_status'];
        }

        if ($saque->liquidar_em !== null && $saque->liquidar_em->isFuture()) {
            return ['ok' => false, 'reason' => 'cooling_period'];
        }

        $user = User::query()->find($saque->user_id);
        if ($user === null) {
            return ['ok' => false, 'reason' => 'user_missing'];
        }

        try {
            return DB::transaction(function () use ($saque, $user): array {
                /** @var Saque $locked */
                $locked = Saque::query()->whereKey($saque->id)->lockForUpdate()->firstOrFail();

                if ($locked->approval_status !== Saque::APPROVAL_APROVADO || $locked->status !== Saque::STATUS_SOLICITADO) {
                    return ['ok' => false, 'reason' => 'race'];
                }

                if ($locked->liquidar_em !== null && $locked->liquidar_em->isFuture()) {
                    return ['ok' => false, 'reason' => 'cooling_period'];
                }

                $result = $this->withdrawals->dispatchIfConfigured($locked, $user);

                if ($result['dispatched']) {
                    $locked->forceFill([
                        'status' => Saque::STATUS_PROCESSANDO,
                        'clientbase_transfer_ref' => $result['reference'],
                    ])->save();

                    AuditLogger::log('finance.withdrawal_dispatched', $locked, [
                        'user_id' => $locked->user_id,
                        'reference' => $result['reference'],
                    ]);

                    return ['ok' => true, 'dispatched' => true];
                }

                return ['ok' => true, 'dispatched' => false, 'reason' => 'manual_flow'];
            });
        } catch (\Throwable $e) {
            report($e);

            return ['ok' => false, 'reason' => $e->getMessage()];
        }
    }
}
