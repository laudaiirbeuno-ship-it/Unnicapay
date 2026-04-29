<?php

namespace App\Services\Relatorios;

use App\Models\Charge;
use App\Models\Client;
use App\Models\Relatorio;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class RelatorioSnapshotBuilder
{
    /**
     * @param  list<int>  $groupClientIds
     * @return array<string, mixed>
     */
    public function build(
        User $merchant,
        string $codigoTipo,
        string $escopo,
        ?int $clientId,
        array $groupClientIds,
        CarbonInterface $periodoInicio,
        CarbonInterface $periodoFim,
    ): array {
        $uid = (int) $merchant->id;
        $ini = $periodoInicio->copy()->startOfDay();
        $fim = $periodoFim->copy()->endOfDay();
        $iniDate = $periodoInicio->toDateString();
        $fimDate = $periodoFim->toDateString();

        $clientIds = $this->resolveClientIds($uid, $escopo, $clientId, $groupClientIds);
        $clientCount = $clientIds->count();

        $chargeBase = Charge::query()
            ->where('user_id', $uid)
            ->whereIn('client_id', $clientIds);

        $receitaTotal = (float) (clone $chargeBase)
            ->where('status', Charge::STATUS_PAGO)
            ->whereBetween('paid_at', [$ini, $fim])
            ->sum('amount');

        $totalCobrancas = (int) (clone $chargeBase)
            ->whereBetween('issued_at', [$iniDate, $fimDate])
            ->count();

        $cobrancasPagas = (int) (clone $chargeBase)
            ->where('status', Charge::STATUS_PAGO)
            ->whereBetween('paid_at', [$ini, $fim])
            ->count();

        $cobrancasAberto = (int) (clone $chargeBase)
            ->whereIn('status', [Charge::STATUS_PENDENTE, Charge::STATUS_VENCIDO])
            ->whereDate('issued_at', '<=', $fimDate)
            ->count();

        $valorEmAberto = (float) (clone $chargeBase)
            ->whereIn('status', [Charge::STATUS_PENDENTE, Charge::STATUS_VENCIDO])
            ->whereDate('issued_at', '<=', $fimDate)
            ->sum('amount');

        $v = Charge::STATUS_VENCIDO;
        $p = Charge::STATUS_PENDENTE;
        $today = now()->toDateString();

        $inadimplentesNoEscopo = Client::query()
            ->where('user_id', $uid)
            ->whereIn('id', $clientIds)
            ->whereExists(function ($q) use ($uid, $v, $p, $today): void {
                $q->selectRaw('1')
                    ->from('charges')
                    ->whereColumn('charges.client_id', 'clients.id')
                    ->where('charges.user_id', $uid)
                    ->where(function ($q2) use ($v, $p, $today): void {
                        $q2->where('charges.status', $v)
                            ->orWhere(function ($q3) use ($p, $today): void {
                                $q3->where('charges.status', $p)
                                    ->whereDate('charges.due_date', '<', $today);
                            });
                    });
            })
            ->count();

        $taxaInadimplencia = $clientCount > 0 ? round(100 * $inadimplentesNoEscopo / $clientCount, 2) : 0.0;
        $percentualAdimplencia = round(max(0, min(100, 100 - $taxaInadimplencia)), 2);
        $ticketMedio = $cobrancasPagas > 0 ? round($receitaTotal / $cobrancasPagas, 2) : 0.0;

        $rotuloEscopo = $this->buildRotuloEscopo($uid, $escopo, $clientId, $groupClientIds, $clientCount);

        return [
            'tipo_relatorio' => Relatorio::labelForCodigoTipo($codigoTipo),
            'codigo_tipo' => $codigoTipo,
            'escopo' => $escopo,
            'client_id' => $escopo === Relatorio::ESCOPO_UM_CLIENTE ? $clientId : null,
            'client_ids_grupo' => $escopo === Relatorio::ESCOPO_GRUPO_CLIENTES ? array_values(array_map('intval', $groupClientIds)) : null,
            'rotulo_escopo' => $rotuloEscopo,
            'periodo_inicio' => $iniDate,
            'periodo_fim' => $fimDate,
            'receita_total' => $receitaTotal,
            'total_clientes' => $clientCount,
            'taxa_inadimplencia' => $taxaInadimplencia,
            'total_cobrancas' => $totalCobrancas,
            'cobrancas_pagas_quantidade' => $cobrancasPagas,
            'cobrancas_aberto_quantidade' => $cobrancasAberto,
            'valor_em_aberto' => $valorEmAberto,
            'ticket_medio_periodo' => $ticketMedio,
            'percentual_adimplencia' => $percentualAdimplencia,
        ];
    }

    /**
     * @param  list<int>  $groupClientIds
     * @return Collection<int, int>
     */
    private function resolveClientIds(int $userId, string $escopo, ?int $clientId, array $groupClientIds): Collection
    {
        if ($escopo === Relatorio::ESCOPO_TODOS_CLIENTES) {
            return Client::query()->where('user_id', $userId)->pluck('id');
        }

        if ($escopo === Relatorio::ESCOPO_UM_CLIENTE && $clientId !== null) {
            return collect([$clientId]);
        }

        if ($escopo === Relatorio::ESCOPO_GRUPO_CLIENTES) {
            return collect($groupClientIds)->map(fn ($id) => (int) $id)->unique()->values();
        }

        return collect();
    }

    /**
     * @param  list<int>  $groupClientIds
     */
    private function buildRotuloEscopo(int $userId, string $escopo, ?int $clientId, array $groupClientIds, int $clientCount): string
    {
        if ($escopo === Relatorio::ESCOPO_TODOS_CLIENTES) {
            return 'Todos os clientes ('.$clientCount.')';
        }

        if ($escopo === Relatorio::ESCOPO_UM_CLIENTE && $clientId !== null) {
            $name = Client::query()->where('user_id', $userId)->whereKey($clientId)->value('name');

            return $name !== null ? (string) $name : 'Cliente #'.$clientId;
        }

        if ($escopo === Relatorio::ESCOPO_GRUPO_CLIENTES) {
            $k = count(array_unique(array_map('intval', $groupClientIds)));

            return 'Grupo selecionado ('.$k.' cliente'.($k !== 1 ? 's' : '').')';
        }

        return '—';
    }
}
