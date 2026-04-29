<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Charge;
use App\Models\Inadimplencia;

final class ChargeInadimplenciaAggregator
{
    /**
     * Cobranças não pagas com vencimento antes do dia corrente (já passou pelo menos um dia civil após o vencimento).
     * Sincroniza linhas em inadimplências por cliente; remove apenas registos criados automaticamente quando deixa de haver atraso.
     */
    public static function syncForUser(int $userId): void
    {
        $today = now()->startOfDay();

        $overdueCharges = Charge::query()
            ->where('user_id', $userId)
            ->whereIn('status', [Charge::STATUS_PENDENTE, Charge::STATUS_VENCIDO])
            ->whereDate('due_date', '<', $today->toDateString())
            ->get(['id', 'client_id', 'amount', 'due_date']);

        $clientIdsWithOverdue = $overdueCharges->pluck('client_id')->unique()->filter()->values();

        Inadimplencia::query()
            ->where('user_id', $userId)
            ->where('is_auto_generated', true)
            ->whereNotIn('client_id', $clientIdsWithOverdue->all() ?: [0])
            ->delete();

        if ($overdueCharges->isEmpty()) {
            return;
        }

        $byClient = $overdueCharges->groupBy('client_id');

        foreach ($byClient as $clientId => $group) {
            $clientId = (int) $clientId;
            if ($clientId <= 0) {
                continue;
            }

            $sum = round((float) $group->sum(fn (Charge $c) => (float) $c->amount), 2);
            $maxDays = (int) $group->max(function (Charge $c) use ($today): int {
                $due = $c->due_date->copy()->startOfDay();

                return max(1, (int) $due->diffInDays($today));
            });

            $existing = Inadimplencia::query()
                ->where('user_id', $userId)
                ->where('client_id', $clientId)
                ->first();

            if ($existing !== null) {
                $existing->valor_em_atraso = $sum;
                $existing->dias_em_atraso = $maxDays;
                if ($existing->is_auto_generated) {
                    if ($existing->status !== Inadimplencia::STATUS_NEGATIVADO) {
                        $existing->status = Inadimplencia::STATUS_COBRANDO;
                    }
                }
                $existing->save();

                continue;
            }

            Inadimplencia::query()->create([
                'user_id' => $userId,
                'client_id' => $clientId,
                'valor_em_atraso' => $sum,
                'dias_em_atraso' => $maxDays,
                'ultima_cobranca_enviada' => null,
                'status' => Inadimplencia::STATUS_COBRANDO,
                'is_auto_generated' => true,
            ]);
        }
    }
}
