<?php

namespace App\Services\Analytics;

use App\Models\Charge;
use App\Models\Client;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\Inadimplencia;
use App\Models\SerasaNegativationRequest;
use App\Models\Transacao;

final class MerchantPageExtraKpisService
{
    /**
     * Quatro cartões adicionais por página (métricas reais do banco).
     *
     * @return list<array{title: string, value: string, hint: string, tone: 'brand'|'red'|'emerald'|'amber'}>
     */
    public function forPage(string $pageKey, int $userId): array
    {
        return match ($pageKey) {
            'inadimplencias' => $this->inadimplencias($userId),
            'contas-receber' => $this->contasReceber($userId),
            'contas-pagar' => $this->contasPagar($userId),
            'transacoes' => $this->transacoes($userId),
            'clientes-lista' => $this->clientesLista($userId),
            'clientes-negativar' => $this->clientesNegativar($userId),
            default => $this->inadimplencias($userId),
        };
    }

    /**
     * @return list<array{title: string, value: string, hint: string, tone: 'brand'|'red'|'emerald'|'amber'}>
     */
    private function inadimplencias(int $userId): array
    {
        $today = now()->toDateString();

        $cobrancasAtraso = (int) Charge::query()
            ->where('user_id', $userId)
            ->where(function ($q) use ($today): void {
                $q->where('status', Charge::STATUS_VENCIDO)
                    ->orWhere(function ($q2) use ($today): void {
                        $q2->where('status', Charge::STATUS_PENDENTE)
                            ->whereDate('due_date', '<', $today);
                    });
            })
            ->count();

        $maiorDivida = (float) (Inadimplencia::query()
            ->where('user_id', $userId)
            ->max('valor_em_atraso') ?? 0);

        $negativados = (int) Inadimplencia::query()
            ->where('user_id', $userId)
            ->where('status', Inadimplencia::STATUS_NEGATIVADO)
            ->count();

        $pedidosSerasa = (int) SerasaNegativationRequest::query()
            ->where('user_id', $userId)
            ->count();

        return [
            [
                'title' => 'Cobranças em atraso',
                'value' => number_format($cobrancasAtraso, 0, ',', '.'),
                'hint' => 'Cobranças vencidas ou pendentes após o vencimento',
                'tone' => 'red',
            ],
            [
                'title' => 'Maior dívida (lista)',
                'value' => 'R$ '.number_format($maiorDivida, 2, ',', '.'),
                'hint' => 'Maior valor em atraso entre os registos de inadimplência',
                'tone' => 'brand',
            ],
            [
                'title' => 'Registos negativados',
                'value' => number_format($negativados, 0, ',', '.'),
                'hint' => 'Linhas com status negativado',
                'tone' => 'amber',
            ],
            [
                'title' => 'Pedidos Serasa (total)',
                'value' => number_format($pedidosSerasa, 0, ',', '.'),
                'hint' => 'Solicitações registadas no histórico',
                'tone' => 'emerald',
            ],
        ];
    }

    /**
     * @return list<array{title: string, value: string, hint: string, tone: 'brand'|'red'|'emerald'|'amber'}>
     */
    private function contasReceber(int $userId): array
    {
        $today = now()->startOfDay();
        $base = ContaReceber::query()->where('user_id', $userId);

        $total = (clone $base)->count();
        $pendentesPrazo = (clone $base)
            ->where('status', Charge::STATUS_PENDENTE)
            ->whereDate('data_vencimento', '>=', $today)
            ->count();
        $vencidas = (clone $base)
            ->where(function ($q) use ($today): void {
                $q->where('status', Charge::STATUS_VENCIDO)
                    ->orWhere(function ($q2) use ($today): void {
                        $q2->where('status', Charge::STATUS_PENDENTE)
                            ->whereDate('data_vencimento', '<', $today);
                    });
            })
            ->count();

        $startMonth = now()->copy()->startOfMonth();
        $endMonth = now()->copy()->endOfMonth();
        $liquidadasMes = (clone $base)
            ->where('status', Charge::STATUS_PAGO)
            ->whereNotNull('data_pagamento')
            ->whereBetween('data_pagamento', [$startMonth, $endMonth])
            ->count();

        return [
            [
                'title' => 'Contas cadastradas',
                'value' => number_format($total, 0, ',', '.'),
                'hint' => 'Total de linhas na conta a receber',
                'tone' => 'brand',
            ],
            [
                'title' => 'Pendentes no prazo',
                'value' => number_format($pendentesPrazo, 0, ',', '.'),
                'hint' => 'Ainda dentro do vencimento',
                'tone' => 'emerald',
            ],
            [
                'title' => 'Vencidas (quantidade)',
                'value' => number_format($vencidas, 0, ',', '.'),
                'hint' => 'Status vencido ou pendente após o vencimento',
                'tone' => 'red',
            ],
            [
                'title' => 'Liquidadas no mês',
                'value' => number_format($liquidadasMes, 0, ',', '.'),
                'hint' => 'Pagamentos confirmados em '.now()->format('m/Y'),
                'tone' => 'brand',
            ],
        ];
    }

    /**
     * @return list<array{title: string, value: string, hint: string, tone: 'brand'|'red'|'emerald'|'amber'}>
     */
    private function contasPagar(int $userId): array
    {
        $today = now()->startOfDay();
        $base = ContaPagar::query()->where('user_id', $userId);

        $total = (clone $base)->count();
        $pendentesPrazo = (clone $base)
            ->where('status', ContaPagar::STATUS_PENDENTE)
            ->whereDate('data_vencimento', '>=', $today)
            ->count();
        $vencidas = (clone $base)
            ->where(function ($q) use ($today): void {
                $q->where('status', ContaPagar::STATUS_VENCIDO)
                    ->orWhere(function ($q2) use ($today): void {
                        $q2->where('status', ContaPagar::STATUS_PENDENTE)
                            ->whereDate('data_vencimento', '<', $today);
                    });
            })
            ->count();

        $startMonth = now()->copy()->startOfMonth();
        $endMonth = now()->copy()->endOfMonth();
        $pagasMes = (clone $base)
            ->where('status', ContaPagar::STATUS_PAGO)
            ->whereNotNull('data_pagamento')
            ->whereBetween('data_pagamento', [$startMonth, $endMonth])
            ->count();

        return [
            [
                'title' => 'Contas cadastradas',
                'value' => number_format($total, 0, ',', '.'),
                'hint' => 'Total de contas a pagar',
                'tone' => 'brand',
            ],
            [
                'title' => 'Pendentes no prazo',
                'value' => number_format($pendentesPrazo, 0, ',', '.'),
                'hint' => 'Vencimento hoje ou futuro',
                'tone' => 'emerald',
            ],
            [
                'title' => 'Vencidas (quantidade)',
                'value' => number_format($vencidas, 0, ',', '.'),
                'hint' => 'Em atraso ou marcadas como vencidas',
                'tone' => 'red',
            ],
            [
                'title' => 'Pagas no mês',
                'value' => number_format($pagasMes, 0, ',', '.'),
                'hint' => 'Baixas confirmadas em '.now()->format('m/Y'),
                'tone' => 'brand',
            ],
        ];
    }

    /**
     * @return list<array{title: string, value: string, hint: string, tone: 'brand'|'red'|'emerald'|'amber'}>
     */
    private function transacoes(int $userId): array
    {
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();
        $baseMes = Transacao::query()
            ->where('user_id', $userId)
            ->whereBetween('ocorrido_em', [$start, $end]);

        $totalMes = (clone $baseMes)->count();
        $entradas = (clone $baseMes)
            ->where('tipo', Transacao::TIPO_ENTRADA)
            ->where('status', Transacao::STATUS_CONCLUIDA)
            ->count();
        $saidas = (clone $baseMes)
            ->where('tipo', Transacao::TIPO_SAIDA)
            ->where('status', Transacao::STATUS_CONCLUIDA)
            ->count();
        $naoConcluidasMes = (clone $baseMes)
            ->where('status', '!=', Transacao::STATUS_CONCLUIDA)
            ->count();

        return [
            [
                'title' => 'Movimentações no mês',
                'value' => number_format($totalMes, 0, ',', '.'),
                'hint' => 'Todas as transações em '.now()->format('m/Y'),
                'tone' => 'brand',
            ],
            [
                'title' => 'Entradas concluídas',
                'value' => number_format($entradas, 0, ',', '.'),
                'hint' => 'Créditos finalizados no mês',
                'tone' => 'emerald',
            ],
            [
                'title' => 'Saídas concluídas',
                'value' => number_format($saidas, 0, ',', '.'),
                'hint' => 'Débitos finalizados no mês',
                'tone' => 'red',
            ],
            [
                'title' => 'Não concluídas (mês)',
                'value' => number_format($naoConcluidasMes, 0, ',', '.'),
                'hint' => 'Pendentes, canceladas ou falhas no período',
                'tone' => 'amber',
            ],
        ];
    }

    /**
     * @return list<array{title: string, value: string, hint: string, tone: 'brand'|'red'|'emerald'|'amber'}>
     */
    private function clientesLista(int $userId): array
    {
        $inicioMes = now()->startOfMonth();
        $fimMes = now()->endOfMonth();

        $totalCobrancas = (int) Charge::query()->where('user_id', $userId)->count();
        $recebidoMes = (float) Charge::query()
            ->where('user_id', $userId)
            ->where('status', Charge::STATUS_PAGO)
            ->whereBetween('paid_at', [$inicioMes, $fimMes])
            ->sum('amount');

        $emAberto = (int) Charge::query()
            ->where('user_id', $userId)
            ->whereIn('status', [Charge::STATUS_PENDENTE, Charge::STATUS_VENCIDO])
            ->count();

        $comPortal = (int) Client::query()
            ->where('user_id', $userId)
            ->whereNotNull('portal_user_id')
            ->count();

        return [
            [
                'title' => 'Cobranças emitidas',
                'value' => number_format($totalCobrancas, 0, ',', '.'),
                'hint' => 'Total de cobranças no sistema',
                'tone' => 'brand',
            ],
            [
                'title' => 'Recebido no mês',
                'value' => 'R$ '.number_format($recebidoMes, 2, ',', '.'),
                'hint' => 'Liquidado em '.now()->format('m/Y'),
                'tone' => 'emerald',
            ],
            [
                'title' => 'Cobranças em aberto',
                'value' => number_format($emAberto, 0, ',', '.'),
                'hint' => 'Pendentes ou vencidas',
                'tone' => 'red',
            ],
            [
                'title' => 'Clientes com portal',
                'value' => number_format($comPortal, 0, ',', '.'),
                'hint' => 'Cadastros associados a utilizador portal',
                'tone' => 'brand',
            ],
        ];
    }

    /**
     * @return list<array{title: string, value: string, hint: string, tone: 'brand'|'red'|'emerald'|'amber'}>
     */
    private function clientesNegativar(int $userId): array
    {
        $totalPedidos = (int) SerasaNegativationRequest::query()
            ->where('user_id', $userId)
            ->count();

        $avgDebt = (float) (SerasaNegativationRequest::query()
            ->where('user_id', $userId)
            ->avg('debt_amount') ?? 0);

        $clientesComPedido = (int) SerasaNegativationRequest::query()
            ->where('user_id', $userId)
            ->distinct()
            ->count('client_id');

        $maiorDeclarado = (float) (SerasaNegativationRequest::query()
            ->where('user_id', $userId)
            ->max('debt_amount') ?? 0);

        return [
            [
                'title' => 'Pedidos Serasa (total)',
                'value' => number_format($totalPedidos, 0, ',', '.'),
                'hint' => 'Todos os pedidos registados',
                'tone' => 'brand',
            ],
            [
                'title' => 'Valor médio (pedido)',
                'value' => 'R$ '.number_format($avgDebt, 2, ',', '.'),
                'hint' => 'Média do valor informado nos pedidos',
                'tone' => 'amber',
            ],
            [
                'title' => 'Clientes com pedido',
                'value' => number_format($clientesComPedido, 0, ',', '.'),
                'hint' => 'Clientes distintos com solicitação',
                'tone' => 'emerald',
            ],
            [
                'title' => 'Maior dívida declarada',
                'value' => 'R$ '.number_format($maiorDeclarado, 2, ',', '.'),
                'hint' => 'Maior valor em pedidos Serasa',
                'tone' => 'red',
            ],
        ];
    }
}
