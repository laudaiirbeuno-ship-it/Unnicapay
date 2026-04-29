<?php

namespace App\Services\Finance;

use App\Models\Charge;
use App\Models\PaymentSplit;
use App\Models\LedgerBatch;
use App\Models\LedgerEntry;
use App\Models\Saque;
use App\Models\User;
use App\Models\WalletBalance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ledger com partidas dobradas e atualização atómica da carteira (wallet_balances).
 * Nunca editar linhas existentes — apenas novos batches.
 */
final class FinancialLedgerService
{
    public const BUCKET_AVAILABLE = 'available';

    public const BUCKET_PENDING = 'pending';

    public const BUCKET_BLOCKED = 'blocked';

    public const BUCKET_CLEARING = 'clearing';

    public const SOURCE_SETTLEMENT = 'charge_settlement';

    public const SOURCE_WITHDRAWAL_RESERVE = 'withdrawal_reserve';

    public const SOURCE_WITHDRAWAL_RELEASE = 'withdrawal_release_reject';

    public const SOURCE_WITHDRAWAL_PAYOUT = 'withdrawal_payout';

    public const SOURCE_ADMIN_ADJUSTMENT = 'admin_adjustment';

    public const SOURCE_SPLIT_COMMISSION = 'split_commission';

    public const SOURCE_SPLIT_RELEASE = 'split_release';

    /**
     * @param  list<array{user_id: ?int, bucket: string, debit: string|float, credit: string|float, memo?: string}>  $lines
     */
    public function postBatch(
        string $source,
        array $lines,
        ?int $actorUserId,
        ?string $idempotencyKey,
        ?string $referenceType,
        ?int $referenceId,
        array $metadata = [],
    ): LedgerBatch {
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existing = LedgerBatch::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return $existing;
            }
        }

        $this->assertBalanced($lines);

        return DB::transaction(function () use ($source, $lines, $actorUserId, $idempotencyKey, $referenceType, $referenceId, $metadata): LedgerBatch {
            $batch = LedgerBatch::query()->create([
                'uuid' => (string) Str::uuid(),
                'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
                'actor_user_id' => $actorUserId,
                'source' => $source,
                'metadata' => $metadata !== [] ? $metadata : null,
            ]);

            $seq = 0;
            foreach ($lines as $line) {
                $seq++;
                LedgerEntry::query()->create([
                    'batch_id' => $batch->id,
                    'sequence' => $seq,
                    'user_id' => $line['user_id'] ?? null,
                    'bucket' => $line['bucket'],
                    'debit' => $this->money($line['debit'] ?? 0),
                    'credit' => $this->money($line['credit'] ?? 0),
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'memo' => $line['memo'] ?? null,
                ]);
            }

            $this->applyWalletDeltasFromLines($lines);

            return $batch->fresh(['entries']);
        });
    }

    public function reserveWithdrawal(int $userId, string $amount, int $saqueId): LedgerBatch
    {
        $a = $this->money($amount);

        return $this->postBatch(
            self::SOURCE_WITHDRAWAL_RESERVE,
            [
                [
                    'user_id' => $userId,
                    'bucket' => self::BUCKET_BLOCKED,
                    'debit' => $a,
                    'credit' => 0,
                    'memo' => 'Reserva para saque',
                ],
                [
                    'user_id' => $userId,
                    'bucket' => self::BUCKET_AVAILABLE,
                    'debit' => 0,
                    'credit' => $a,
                    'memo' => 'Reserva para saque',
                ],
            ],
            $userId,
            'withdrawal_reserve:saque:'.$saqueId,
            Saque::class,
            $saqueId,
            ['saque_id' => $saqueId],
        );
    }

    public function releaseWithdrawalReserve(int $userId, string $amount, int $saqueId): LedgerBatch
    {
        $a = $this->money($amount);

        return $this->postBatch(
            self::SOURCE_WITHDRAWAL_RELEASE,
            [
                [
                    'user_id' => $userId,
                    'bucket' => self::BUCKET_AVAILABLE,
                    'debit' => $a,
                    'credit' => 0,
                    'memo' => 'Liberação por recusa/cancelamento de saque',
                ],
                [
                    'user_id' => $userId,
                    'bucket' => self::BUCKET_BLOCKED,
                    'debit' => 0,
                    'credit' => $a,
                    'memo' => 'Liberação por recusa/cancelamento de saque',
                ],
            ],
            $userId,
            'withdrawal_release:saque:'.$saqueId,
            Saque::class,
            $saqueId,
            ['saque_id' => $saqueId],
        );
    }

    public function creditFromChargeSettlement(int $userId, string $amount, int $chargeId, ?string $webhookIdempotencyKey): LedgerBatch
    {
        $a = $this->money($amount);
        $idem = $webhookIdempotencyKey !== null && $webhookIdempotencyKey !== ''
            ? 'settlement:webhook:'.$webhookIdempotencyKey
            : 'settlement:charge:'.$chargeId;

        return $this->postBatch(
            self::SOURCE_SETTLEMENT,
            [
                [
                    'user_id' => $userId,
                    'bucket' => self::BUCKET_AVAILABLE,
                    'debit' => $a,
                    'credit' => 0,
                    'memo' => 'Liquidação de cobrança',
                ],
                [
                    'user_id' => null,
                    'bucket' => self::BUCKET_CLEARING,
                    'debit' => 0,
                    'credit' => $a,
                    'memo' => 'Contrapartida sistema (liquidação)',
                ],
            ],
            null,
            $idem,
            Charge::class,
            $chargeId,
            ['charge_id' => $chargeId],
        );
    }

    /**
     * Liquidação com split: comerciante recebe líquido em disponível; comissões em pendente (antifraude).
     *
     * @param  list<array{user_id:int, amount:string, memo?:string}>  $pendingSplits
     */
    public function settleChargeWithSplits(
        int $merchantUserId,
        string $grossAmount,
        string $merchantNetAmount,
        int $chargeId,
        ?string $webhookIdempotencyKey,
        array $pendingSplits,
    ): LedgerBatch {
        $gross = $this->money($grossAmount);
        $net = $this->money($merchantNetAmount);

        $idem = $webhookIdempotencyKey !== null && $webhookIdempotencyKey !== ''
            ? 'settlement:webhook:'.$webhookIdempotencyKey
            : 'settlement:charge:'.$chargeId;

        $lines = [
            [
                'user_id' => $merchantUserId,
                'bucket' => self::BUCKET_AVAILABLE,
                'debit' => $net,
                'credit' => 0,
                'memo' => 'Liquidação de cobrança (líquido após split)',
            ],
        ];

        foreach ($pendingSplits as $row) {
            $uid = (int) ($row['user_id'] ?? 0);
            $amt = $this->money($row['amount'] ?? 0);
            if ($uid <= 0 || bccomp($amt, '0', 2) <= 0) {
                continue;
            }
            $lines[] = [
                'user_id' => $uid,
                'bucket' => self::BUCKET_PENDING,
                'debit' => $amt,
                'credit' => 0,
                'memo' => $row['memo'] ?? 'Comissão split (pendente)',
            ];
        }

        $lines[] = [
            'user_id' => null,
            'bucket' => self::BUCKET_CLEARING,
            'debit' => 0,
            'credit' => $gross,
            'memo' => 'Contrapartida sistema (liquidação bruta)',
        ];

        return $this->postBatch(
            self::SOURCE_SPLIT_COMMISSION,
            $lines,
            null,
            $idem,
            Charge::class,
            $chargeId,
            ['charge_id' => $chargeId, 'gross' => $gross, 'merchant_net' => $net],
        );
    }

    public function releaseSplitPendingToAvailable(int $userId, string $amount, int $paymentSplitId): LedgerBatch
    {
        $a = $this->money($amount);

        return $this->postBatch(
            self::SOURCE_SPLIT_RELEASE,
            [
                [
                    'user_id' => $userId,
                    'bucket' => self::BUCKET_PENDING,
                    'debit' => 0,
                    'credit' => $a,
                    'memo' => 'Liberação comissão split (pendente → disponível)',
                ],
                [
                    'user_id' => $userId,
                    'bucket' => self::BUCKET_AVAILABLE,
                    'debit' => $a,
                    'credit' => 0,
                    'memo' => 'Liberação comissão split (pendente → disponível)',
                ],
            ],
            null,
            'split_release:payment_split:'.$paymentSplitId,
            PaymentSplit::class,
            $paymentSplitId,
            ['payment_split_id' => $paymentSplitId],
        );
    }

    /**
     * Saída definitiva do saldo bloqueado após pagamento externo confirmado.
     */
    public function finalizeWithdrawalPayout(int $userId, string $amount, int $saqueId): LedgerBatch
    {
        $a = $this->money($amount);

        return $this->postBatch(
            self::SOURCE_WITHDRAWAL_PAYOUT,
            [
                [
                    'user_id' => null,
                    'bucket' => self::BUCKET_CLEARING,
                    'debit' => $a,
                    'credit' => 0,
                    'memo' => 'Saída para rede de pagamentos',
                ],
                [
                    'user_id' => $userId,
                    'bucket' => self::BUCKET_BLOCKED,
                    'debit' => 0,
                    'credit' => $a,
                    'memo' => 'Saque concluído',
                ],
            ],
            null,
            'withdrawal_payout:saque:'.$saqueId,
            Saque::class,
            $saqueId,
            ['saque_id' => $saqueId],
        );
    }

    /**
     * Ajuste supervisionado: aumenta saldo disponível do utilizador alvo (apenas superadmin).
     *
     * @param  array<string, mixed>  $metadata
     */
    public function postAdminAdjustment(
        int $targetUserId,
        string $signedAmount,
        int $adminUserId,
        array $metadata = [],
    ): LedgerBatch {
        $raw = $this->money($signedAmount);
        if (bccomp($raw, '0', 2) === 0) {
            throw new \InvalidArgumentException('Valor de ajuste inválido.');
        }

        $isCredit = bccomp($raw, '0', 2) > 0;
        $abs = $isCredit ? $raw : bcmul($raw, '-1', 2);

        if ($isCredit) {
            $lines = [
                [
                    'user_id' => $targetUserId,
                    'bucket' => self::BUCKET_AVAILABLE,
                    'debit' => $abs,
                    'credit' => 0,
                    'memo' => 'Ajuste administrativo (crédito)',
                ],
                [
                    'user_id' => null,
                    'bucket' => self::BUCKET_CLEARING,
                    'debit' => 0,
                    'credit' => $abs,
                    'memo' => 'Contrapartida ajuste plataforma',
                ],
            ];
        } else {
            $lines = [
                [
                    'user_id' => $targetUserId,
                    'bucket' => self::BUCKET_AVAILABLE,
                    'debit' => 0,
                    'credit' => $abs,
                    'memo' => 'Ajuste administrativo (débito)',
                ],
                [
                    'user_id' => null,
                    'bucket' => self::BUCKET_CLEARING,
                    'debit' => $abs,
                    'credit' => 0,
                    'memo' => 'Contrapartida ajuste plataforma',
                ],
            ];
        }

        return $this->postBatch(
            self::SOURCE_ADMIN_ADJUSTMENT,
            $lines,
            $adminUserId,
            'admin_adj:'.uniqid('', true),
            User::class,
            $targetUserId,
            $metadata,
        );
    }

    /**
     * @param  list<array{user_id: ?int, bucket: string, debit: mixed, credit: mixed}>  $lines
     */
    private function assertBalanced(array $lines): void
    {
        $d = '0';
        $c = '0';
        foreach ($lines as $line) {
            $d = bcadd($d, $this->money($line['debit'] ?? 0), 2);
            $c = bcadd($c, $this->money($line['credit'] ?? 0), 2);
        }
        if (bccomp($d, $c, 2) !== 0) {
            throw new \RuntimeException('Lote contabilístico desbalanceado: débitos '.$d.' ≠ créditos '.$c.'.');
        }
    }

    /**
     * @param  list<array{user_id: ?int, bucket: string, debit: mixed, credit: mixed}>  $lines
     */
    private function applyWalletDeltasFromLines(array $lines): void
    {
        $deltas = [];

        foreach ($lines as $line) {
            $uid = $line['user_id'] ?? null;
            if ($uid === null) {
                continue;
            }
            $bucket = $line['bucket'];
            if (! in_array($bucket, [self::BUCKET_AVAILABLE, self::BUCKET_PENDING, self::BUCKET_BLOCKED], true)) {
                continue;
            }
            $debit = $this->money($line['debit'] ?? 0);
            $credit = $this->money($line['credit'] ?? 0);
            $delta = bcsub($debit, $credit, 2);
            if (bccomp($delta, '0', 2) === 0) {
                continue;
            }
            $key = (string) $uid.'|'.$bucket;
            if (! isset($deltas[$key])) {
                $deltas[$key] = [
                    'user_id' => (int) $uid,
                    'bucket' => $bucket,
                    'delta' => $delta,
                ];
            } else {
                $deltas[$key]['delta'] = bcadd($deltas[$key]['delta'], $delta, 2);
            }
        }

        foreach ($deltas as $row) {
            $wallet = WalletBalance::query()->where('user_id', $row['user_id'])->lockForUpdate()->first();
            if ($wallet === null) {
                WalletBalance::query()->create([
                    'user_id' => $row['user_id'],
                    'available_balance' => 0,
                    'pending_balance' => 0,
                    'blocked_balance' => 0,
                ]);
                $wallet = WalletBalance::query()->where('user_id', $row['user_id'])->lockForUpdate()->firstOrFail();
            }

            $col = match ($row['bucket']) {
                self::BUCKET_AVAILABLE => 'available_balance',
                self::BUCKET_PENDING => 'pending_balance',
                self::BUCKET_BLOCKED => 'blocked_balance',
                default => throw new \RuntimeException('Bucket inválido.'),
            };

            $newVal = bcadd($this->money($wallet->{$col}), $row['delta'], 2);
            if (bccomp($newVal, '0', 2) < 0) {
                throw new \RuntimeException(
                    'Saldo insuficiente no bucket '.$row['bucket'].' para o utilizador '.$row['user_id'].'.'
                );
            }

            $wallet->forceFill([$col => $newVal])->save();
        }
    }

    private function money(float|int|string $v): string
    {
        return number_format((float) $v, 2, '.', '');
    }
}
