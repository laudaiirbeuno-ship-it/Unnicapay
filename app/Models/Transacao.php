<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transacao extends Model
{
    protected $table = 'transacoes';

    public const TIPO_ENTRADA = 'entrada';

    public const TIPO_SAIDA = 'saida';

    public const STATUS_PENDENTE = 'pendente';

    public const STATUS_CONCLUIDA = 'concluida';

    public const STATUS_CANCELADA = 'cancelada';

    public const STATUS_FALHOU = 'falhou';

    public const CAT_COBRANCA = 'cobranca';

    public const CAT_ASSINATURA = 'assinatura';

    public const CAT_SAQUE = 'saque';

    public const CAT_TAXA = 'taxa';

    public const CAT_TRANSFERENCIA = 'transferencia';

    public const CAT_AJUSTE = 'ajuste';

    public const CAT_COMISSAO_SPLIT = 'comissao_split';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'saque_id',
        'charge_id',
        'tipo',
        'categoria',
        'descricao',
        'valor',
        'status',
        'ocorrido_em',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'ocorrido_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, Transacao>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Saque, Transacao>
     */
    public function saque(): BelongsTo
    {
        return $this->belongsTo(Saque::class);
    }

    /**
     * @return BelongsTo<Charge, Transacao>
     */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    public static function tipoLabel(string $tipo): string
    {
        return match ($tipo) {
            self::TIPO_ENTRADA => 'Entrada',
            self::TIPO_SAIDA => 'Saída',
            default => $tipo,
        };
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_PENDENTE => 'Pendente',
            self::STATUS_CONCLUIDA => 'Concluída',
            self::STATUS_CANCELADA => 'Cancelada',
            self::STATUS_FALHOU => 'Falhou',
            default => $status,
        };
    }

    public static function categoriaLabel(string $categoria): string
    {
        return match ($categoria) {
            self::CAT_COBRANCA => 'Cobrança',
            self::CAT_ASSINATURA => 'Assinatura',
            self::CAT_SAQUE => 'Saque',
            self::CAT_TAXA => 'Taxa',
            self::CAT_TRANSFERENCIA => 'Transferência',
            self::CAT_AJUSTE => 'Ajuste',
            self::CAT_COMISSAO_SPLIT => 'Comissão (split)',
            default => $categoria,
        };
    }
}
