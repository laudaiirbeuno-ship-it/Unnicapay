<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Orcamento extends Model
{
    /** @use HasFactory<\Database\Factories\OrcamentoFactory> */
    use HasFactory;

    public const STATUS_RASCUNHO = 'rascunho';
    public const STATUS_ENVIADO = 'enviado';
    public const STATUS_APROVADO = 'aprovado';
    public const STATUS_REJEITADO = 'rejeitado';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'client_id',
        'titulo',
        'descricao',
        'valor_total',
        'validade',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor_total' => 'decimal:2',
            'validade' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, Orcamento>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Client, Orcamento>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /**
     * @return HasMany<Contrato, Orcamento>
     */
    public function contratos(): HasMany
    {
        return $this->hasMany(Contrato::class, 'orcamento_id');
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_RASCUNHO => 'Rascunho',
            self::STATUS_ENVIADO => 'Enviado',
            self::STATUS_APROVADO => 'Aprovado',
            self::STATUS_REJEITADO => 'Rejeitado',
            default => ucfirst($status),
        };
    }
}

