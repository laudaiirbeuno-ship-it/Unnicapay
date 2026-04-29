<?php

namespace App\Actions\Finance;

use App\Models\BankAccount;
use App\Models\Saque;
use App\Models\Transacao;
use App\Models\User;
use App\Models\WalletBalance;
use App\Services\AuditLogger;
use App\Services\Finance\FinancialLedgerService;
use Illuminate\Support\Facades\DB;

/**
 * Pedido de saque — mesma regra para painel web e API REST (ledger + transação).
 */
final class RequestWithdrawalAction
{
    public function __construct(
        private readonly FinancialLedgerService $ledger,
    ) {}

    /**
     * @param  array{valor: float|int|string, bank_account_id: int, client_request_id?: string|null}  $data
     * @return array{saque_id: int, liquidar_em: ?string}
     */
    public function execute(User $user, array $data, string $channel = 'web'): array
    {
        $amount = round((float) $data['valor'], 2);

        $account = BankAccount::query()
            ->where('user_id', $user->id)
            ->whereKey((int) $data['bank_account_id'])
            ->firstOrFail();
        $pix = trim((string) ($account->pix_key ?? ''));
        if ($pix === '') {
            throw new \RuntimeException('A conta selecionada não tem chave PIX registada em Perfil → Contas bancárias.');
        }

        $delayHours = (int) config('finance.withdrawal_delay_hours', 48);
        $riskScore = $this->computeRiskScore($amount);

        return DB::transaction(function () use ($user, $data, $amount, $account, $pix, $delayHours, $riskScore, $channel): array {
            $wallet = WalletBalance::query()->where('user_id', $user->id)->lockForUpdate()->first();
            if ($wallet === null) {
                WalletBalance::query()->create([
                    'user_id' => $user->id,
                    'available_balance' => 0,
                    'pending_balance' => 0,
                    'blocked_balance' => 0,
                ]);
                $wallet = WalletBalance::query()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            }

            if (round((float) $wallet->available_balance, 2) < $amount) {
                throw new \RuntimeException('Saldo disponível insuficiente.');
            }

            $clientRequestId = isset($data['client_request_id']) ? trim((string) $data['client_request_id']) : null;
            if ($clientRequestId === '') {
                $clientRequestId = null;
            }

            $saque = Saque::query()->create([
                'user_id' => $user->id,
                'bank_account_id' => $account->id,
                'valor' => $amount,
                'destino' => $pix,
                'status' => Saque::STATUS_SOLICITADO,
                'approval_status' => Saque::APPROVAL_PENDENTE,
                'liquidar_em' => now()->addHours($delayHours),
                'risk_score' => $riskScore,
                'client_request_id' => $clientRequestId,
                'solicitado_em' => now(),
            ]);

            $this->ledger->reserveWithdrawal((int) $user->id, (string) $amount, (int) $saque->id);

            Transacao::query()->create([
                'user_id' => $user->id,
                'saque_id' => $saque->id,
                'tipo' => Transacao::TIPO_SAIDA,
                'categoria' => Transacao::CAT_SAQUE,
                'descricao' => 'Saque solicitado #'.str_pad((string) $saque->id, 4, '0', STR_PAD_LEFT),
                'valor' => $amount,
                'status' => Transacao::STATUS_PENDENTE,
                'ocorrido_em' => now(),
            ]);

            AuditLogger::log('finance.withdrawal_requested', $saque, [
                'valor' => (string) $amount,
                'liquidar_em' => $saque->liquidar_em?->toIso8601String(),
                'channel' => $channel,
            ]);

            return [
                'saque_id' => (int) $saque->id,
                'liquidar_em' => $saque->liquidar_em?->toIso8601String(),
            ];
        });
    }

    private function computeRiskScore(float $amount): int
    {
        $high = (int) config('finance.withdrawal_high_amount_cents', 5000000);
        $cents = (int) round($amount * 100);
        $score = 10;
        if ($cents >= $high) {
            $score += 40;
        }
        if ($amount >= 50000) {
            $score += 25;
        }

        return min(100, $score);
    }
}
