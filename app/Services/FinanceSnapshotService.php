<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\Client;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\Subscription;
use App\Models\User;

class FinanceSnapshotService
{
    /**
     * @return array<string, mixed>
     */
    public function buildFor(User $user): array
    {
        $uid = (int) $user->id;
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $inadimplenciaTotal = (float) Charge::query()
            ->where('user_id', $uid)
            ->where(function ($q) use ($today): void {
                $q->where('status', Charge::STATUS_VENCIDO)
                    ->orWhere(function ($q2) use ($today): void {
                        $q2->where('status', Charge::STATUS_PENDENTE)
                            ->whereDate('due_date', '<', $today);
                    });
            })
            ->sum('amount');

        $contasReceberAbertas = (float) ContaReceber::query()
            ->where('user_id', $uid)
            ->where('status', '!=', ContaReceber::STATUS_PAGO)
            ->sum('valor');

        $contasPagarAbertas = (float) ContaPagar::query()
            ->where('user_id', $uid)
            ->where('status', '!=', ContaPagar::STATUS_PAGO)
            ->sum('valor');

        $entradaMes = (float) Charge::query()
            ->where('user_id', $uid)
            ->where('status', Charge::STATUS_PAGO)
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount');

        $saidaMes = (float) ContaPagar::query()
            ->where('user_id', $uid)
            ->where('status', ContaPagar::STATUS_PAGO)
            ->whereBetween('data_pagamento', [$monthStart, $monthEnd])
            ->sum('valor');

        $assinaturasAtivas = Subscription::query()
            ->where('user_id', $uid)
            ->where('status', Subscription::STATUS_ATIVA)
            ->count();

        $clientesInadimplentes = Client::query()
            ->where('user_id', $uid)
            ->whereExists(function ($q) use ($uid, $today): void {
                $q->selectRaw('1')
                    ->from('charges')
                    ->whereColumn('charges.client_id', 'clients.id')
                    ->where('charges.user_id', $uid)
                    ->where(function ($q2) use ($today): void {
                        $q2->where('charges.status', Charge::STATUS_VENCIDO)
                            ->orWhere(function ($q3) use ($today): void {
                                $q3->where('charges.status', Charge::STATUS_PENDENTE)
                                    ->whereDate('charges.due_date', '<', $today);
                            });
                    });
            })
            ->count();

        return [
            'reference_date' => now()->format('Y-m-d'),
            'month_reference' => now()->format('m/Y'),
            'totals' => [
                'clientes' => Client::query()->where('user_id', $uid)->count(),
                'clientes_inadimplentes' => $clientesInadimplentes,
                'cobrancas_total' => Charge::query()->where('user_id', $uid)->count(),
                'cobrancas_pagas' => Charge::query()->where('user_id', $uid)->where('status', Charge::STATUS_PAGO)->count(),
                'cobrancas_pendentes' => Charge::query()->where('user_id', $uid)->where('status', Charge::STATUS_PENDENTE)->count(),
                'cobrancas_vencidas' => Charge::query()->where('user_id', $uid)->where('status', Charge::STATUS_VENCIDO)->count(),
                'assinaturas_ativas' => $assinaturasAtivas,
            ],
            'amounts_brl' => [
                'inadimplencia_total' => round($inadimplenciaTotal, 2),
                'contas_a_receber_abertas' => round($contasReceberAbertas, 2),
                'contas_a_pagar_abertas' => round($contasPagarAbertas, 2),
                'entrada_mes' => round($entradaMes, 2),
                'saida_mes' => round($saidaMes, 2),
                'saldo_mes' => round($entradaMes - $saidaMes, 2),
            ],
        ];
    }
}

