<?php

namespace Database\Factories;

use App\Models\Relatorio;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Relatorio>
 */
class RelatorioFactory extends Factory
{
    protected $model = Relatorio::class;

    public function definition(): array
    {
        $ini = fake()->dateTimeBetween('-3 months', '-1 week');
        $fim = (clone $ini)->modify('+1 month');

        return [
            'user_id' => User::factory(),
            'tipo_relatorio' => Relatorio::labelForCodigoTipo(Relatorio::CODIGO_RESUMO_FINANCEIRO),
            'codigo_tipo' => Relatorio::CODIGO_RESUMO_FINANCEIRO,
            'escopo' => Relatorio::ESCOPO_TODOS_CLIENTES,
            'client_id' => null,
            'client_ids_grupo' => null,
            'rotulo_escopo' => 'Todos os clientes (0)',
            'periodo_inicio' => $ini,
            'periodo_fim' => $fim,
            'receita_total' => fake()->randomFloat(2, 1000, 50000),
            'total_clientes' => fake()->numberBetween(5, 200),
            'taxa_inadimplencia' => fake()->randomFloat(2, 0, 25),
            'total_cobrancas' => fake()->numberBetween(10, 500),
            'cobrancas_pagas_quantidade' => fake()->numberBetween(5, 200),
            'cobrancas_aberto_quantidade' => fake()->numberBetween(0, 50),
            'valor_em_aberto' => fake()->randomFloat(2, 0, 10000),
            'ticket_medio_periodo' => fake()->randomFloat(2, 50, 500),
            'percentual_adimplencia' => fake()->randomFloat(2, 60, 100),
        ];
    }
}
