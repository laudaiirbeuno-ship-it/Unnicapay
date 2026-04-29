<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inadimplencia extends Model
{
    /** @use HasFactory<\Database\Factories\InadimplenciaFactory> */
    use HasFactory;

    protected $table = 'inadimplencias';

    public const STATUS_COBRANDO = 'cobrando';

    public const STATUS_NEGATIVADO = 'negativado';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'client_id',
        'valor_em_atraso',
        'dias_em_atraso',
        'ultima_cobranca_enviada',
        'status',
        'is_auto_generated',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor_em_atraso' => 'decimal:2',
            'dias_em_atraso' => 'integer',
            'ultima_cobranca_enviada' => 'date',
            'is_auto_generated' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, Inadimplencia>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Client, Inadimplencia>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_NEGATIVADO => 'Negativado',
            default => 'Cobrando',
        };
    }
}
