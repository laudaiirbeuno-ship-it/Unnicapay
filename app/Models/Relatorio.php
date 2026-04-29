<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Relatorio extends Model
{
    /** @use HasFactory<\Database\Factories\RelatorioFactory> */
    use HasFactory;

    public const CODIGO_RESUMO_FINANCEIRO = 'resumo_financeiro';

    public const CODIGO_COBRANCAS_LIQUIDACAO = 'cobrancas_liquidacao';

    public const CODIGO_CARTEIRA_INADIMPLENCIA = 'carteira_inadimplencia';

    public const CODIGO_PERFORMANCE_CLIENTES = 'performance_clientes';

    public const CODIGO_FLUXO_OPERACIONAL = 'fluxo_operacional';

    public const CODIGO_COMPARATIVO_PERIODOS = 'comparativo_periodos';

    public const ESCOPO_TODOS_CLIENTES = 'todos_clientes';

    public const ESCOPO_UM_CLIENTE = 'um_cliente';

    public const ESCOPO_GRUPO_CLIENTES = 'grupo_clientes';

    protected $table = 'relatorios';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'tipo_relatorio',
        'codigo_tipo',
        'escopo',
        'client_id',
        'client_ids_grupo',
        'rotulo_escopo',
        'periodo_inicio',
        'periodo_fim',
        'receita_total',
        'total_clientes',
        'taxa_inadimplencia',
        'total_cobrancas',
        'cobrancas_pagas_quantidade',
        'cobrancas_aberto_quantidade',
        'valor_em_aberto',
        'ticket_medio_periodo',
        'percentual_adimplencia',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'periodo_inicio' => 'date',
            'periodo_fim' => 'date',
            'receita_total' => 'decimal:2',
            'total_clientes' => 'integer',
            'taxa_inadimplencia' => 'decimal:2',
            'client_ids_grupo' => 'array',
            'total_cobrancas' => 'integer',
            'cobrancas_pagas_quantidade' => 'integer',
            'cobrancas_aberto_quantidade' => 'integer',
            'valor_em_aberto' => 'decimal:2',
            'ticket_medio_periodo' => 'decimal:2',
            'percentual_adimplencia' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, Relatorio>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Client, Relatorio>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return array<string, string>
     */
    public static function codigosTipoComLabel(): array
    {
        return [
            self::CODIGO_RESUMO_FINANCEIRO => 'Resumo financeiro consolidado',
            self::CODIGO_COBRANCAS_LIQUIDACAO => 'Cobranças e liquidação',
            self::CODIGO_CARTEIRA_INADIMPLENCIA => 'Carteira e inadimplência',
            self::CODIGO_PERFORMANCE_CLIENTES => 'Performance por carteira de clientes',
            self::CODIGO_FLUXO_OPERACIONAL => 'Fluxo operacional (emitidas x pagas)',
            self::CODIGO_COMPARATIVO_PERIODOS => 'Comparativo de períodos',
        ];
    }

    public static function labelForCodigoTipo(string $codigo): string
    {
        return self::codigosTipoComLabel()[$codigo] ?? $codigo;
    }

    public static function escoposComLabel(): array
    {
        return [
            self::ESCOPO_TODOS_CLIENTES => 'Todos os clientes',
            self::ESCOPO_UM_CLIENTE => 'Um cliente (individual)',
            self::ESCOPO_GRUPO_CLIENTES => 'Grupo de clientes',
        ];
    }

    public function labelEscopo(): string
    {
        return self::escoposComLabel()[$this->escopo] ?? $this->escopo;
    }
}
