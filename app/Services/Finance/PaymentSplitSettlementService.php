<?php

namespace App\Services\Finance;

use App\Models\Charge;
use App\Models\PaymentSplit;
use App\Models\Role;
use App\Models\Transacao;
use App\Models\User;
use App\Services\AuditLogger;

/**
 * Calcula e regista splits na liquidação (webhook), ledger imutável e linhas em {@see PaymentSplit}.
 */
final class PaymentSplitSettlementService
{
    public function __construct(
        private readonly FinancialLedgerService $ledger,
    ) {}

    public function platformSuperadminId(): ?int
    {
        $raw = config('finance.platform_superadmin_user_id');
        if ($raw !== null && $raw !== '' && is_numeric($raw)) {
            $id = (int) $raw;
            if ($id > 0 && User::query()->whereKey($id)->exists()) {
                return $id;
            }
        }

        return User::query()
            ->whereHas('role', static fn ($q) => $q->where('name', Role::SUPERADMIN))
            ->orderBy('id')
            ->value('id');
    }

    /**
     * @return list<array{user_id:int, role:string, amount:string, percentage:?string, memo:string}>
     */
    public function computeSplitRows(Charge $charge): array
    {
        $gross = $this->money($charge->amount);
        if (bccomp($gross, '0', 2) <= 0) {
            return [];
        }

        $merchantId = (int) $charge->user_id;
        $rows = [];

        $superId = $this->platformSuperadminId();
        if ($superId !== null && $superId !== $merchantId) {
            $super = User::query()->whereKey($superId)->first();
            if ($super !== null) {
                $c = $this->computeCommissionForUser($super, $gross, true);
                if (bccomp($c['amount'], '0', 2) > 0) {
                    $rows[] = [
                        'user_id' => $superId,
                        'role' => PaymentSplit::ROLE_SUPERADMIN,
                        'amount' => $c['amount'],
                        'percentage' => $c['percentage'],
                        'memo' => 'Comissão plataforma (superadmin)',
                    ];
                }
            }
        }

        $merchant = User::query()->whereKey($merchantId)->first();
        $adminRevendaId = $merchant !== null && $merchant->admin_revenda_user_id !== null
            ? (int) $merchant->admin_revenda_user_id
            : null;

        if ($adminRevendaId !== null && $adminRevendaId !== $merchantId) {
            $admin = User::query()->whereKey($adminRevendaId)->first();
            if ($admin !== null && $admin->isAdminRevenda()) {
                $c = $this->computeCommissionForUser($admin, $gross, false);
                if (bccomp($c['amount'], '0', 2) > 0) {
                    $rows[] = [
                        'user_id' => $adminRevendaId,
                        'role' => PaymentSplit::ROLE_ADMIN_REVENDA,
                        'amount' => $c['amount'],
                        'percentage' => $c['percentage'],
                        'memo' => 'Comissão rede (admin revenda)',
                    ];
                }
            }
        }

        $this->scaleRowsToGrossCap($rows, $gross);

        return $rows;
    }

    /**
     * @param  list<array{user_id:int, role:string, amount:string, percentage:?string, memo:string}>  $rows
     */
    private function scaleRowsToGrossCap(array &$rows, string $gross): void
    {
        $sum = '0';
        foreach ($rows as $r) {
            $sum = bcadd($sum, $r['amount'], 2);
        }
        if (bccomp($sum, $gross, 2) <= 0) {
            return;
        }

        $factor = bcdiv($gross, $sum, 8);
        foreach ($rows as $i => $r) {
            $rows[$i]['amount'] = $this->money(bcmul($r['amount'], $factor, 8));
        }

        $sum2 = '0';
        foreach ($rows as $r) {
            $sum2 = bcadd($sum2, $r['amount'], 2);
        }
        $diff = bcsub($gross, $sum2, 2);
        if (bccomp($diff, '0', 2) !== 0 && $rows !== []) {
            $rows[array_key_last($rows)]['amount'] = $this->money(
                bcadd($rows[array_key_last($rows)]['amount'], $diff, 8)
            );
        }
    }

    /**
     * @return array{amount: string, percentage: ?string}
     */
    private function computeCommissionForUser(User $user, string $gross, bool $isSuperadminDefaultPath): array
    {
        $mode = (string) ($user->split_commission_mode ?? 'percent');
        if ($mode === 'fixed') {
            $fixed = $user->split_commission_fixed;
            $raw = $fixed !== null ? $this->money($fixed) : '0';
            $amt = bccomp($raw, $gross, 2) > 0 ? $gross : $raw;

            return ['amount' => $this->money($amt), 'percentage' => null];
        }

        $p = $user->split_commission_percent;
        if ($p === null) {
            $default = $isSuperadminDefaultPath
                ? (float) config('finance.default_superadmin_split_percent', 0)
                : (float) config('finance.default_admin_revenda_split_percent', 0);
            $p = (string) $default;
        } else {
            $p = number_format((float) $p, 4, '.', '');
        }

        if (bccomp($p, '0', 4) <= 0) {
            return ['amount' => '0.00', 'percentage' => null];
        }

        $amt = bcmul($gross, bcdiv($p, '100', 8), 8);
        $amt = $this->money($amt);
        if (bccomp($amt, $gross, 2) > 0) {
            $amt = $gross;
        }

        return ['amount' => $amt, 'percentage' => $p];
    }

    public function applyForPaidCharge(Charge $locked, string $eventId): void
    {
        $gross = $this->money($locked->amount);
        $merchantId = (int) $locked->user_id;

        $splitRows = $this->computeSplitRows($locked);
        $splitTotal = '0';
        foreach ($splitRows as $r) {
            $splitTotal = bcadd($splitTotal, $r['amount'], 2);
        }

        $net = bcsub($gross, $splitTotal, 2);
        if (bccomp($net, '0', 2) < 0) {
            $net = '0.00';
        }

        $pendingForLedger = [];
        foreach ($splitRows as $r) {
            $pendingForLedger[] = [
                'user_id' => $r['user_id'],
                'amount' => $r['amount'],
                'memo' => $r['memo'],
            ];
        }

        $this->ledger->settleChargeWithSplits(
            $merchantId,
            $gross,
            $net,
            (int) $locked->id,
            $eventId,
            $pendingForLedger,
        );

        if (! Transacao::query()
            ->where('charge_id', $locked->id)
            ->where('categoria', Transacao::CAT_COBRANCA)
            ->where('tipo', Transacao::TIPO_ENTRADA)
            ->exists()) {
            $transacao = Transacao::query()->create([
                'user_id' => $merchantId,
                'saque_id' => null,
                'charge_id' => $locked->id,
                'tipo' => Transacao::TIPO_ENTRADA,
                'categoria' => Transacao::CAT_COBRANCA,
                'descricao' => 'Liquidação cobrança #'.$locked->id.' (líquido após split)',
                'valor' => $net,
                'status' => Transacao::STATUS_CONCLUIDA,
                'ocorrido_em' => now(),
            ]);

            foreach ($splitRows as $r) {
                $ps = PaymentSplit::query()->create([
                    'transaction_id' => $transacao->id,
                    'user_id' => $r['user_id'],
                    'source_user_id' => $merchantId,
                    'role' => $r['role'],
                    'amount' => $r['amount'],
                    'percentage' => $r['percentage'],
                    'created_at' => now(),
                ]);

                AuditLogger::log('finance.payment_split_created', $ps, [
                    'payment_split_role' => $r['role'],
                    'beneficiary_user_id' => $r['user_id'],
                    'source_user_id' => $merchantId,
                    'charge_id' => $locked->id,
                    'amount' => $r['amount'],
                ]);

                // Notificar o beneficiário do split (SuperAdmin ou Admin Revenda)
                $beneficiary = User::find($r['user_id']);
                if ($beneficiary) {
                    $beneficiary->notify(new \App\Notifications\AppNotification(
                        'Comissão de Split Recebida',
                        "Você recebeu uma comissão de R$ " . number_format($r['amount'], 2, ',', '.') . " referente à cobrança #{$locked->id} do comerciante {$locked->user->name}.",
                        'split_received',
                        route('split.index')
                    ));
                }
            }
        }
    }

    private function money(float|int|string|null $v): string
    {
        return number_format((float) $v, 2, '.', '');
    }
}
