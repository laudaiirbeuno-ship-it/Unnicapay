<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContaReceber extends Model
{
    protected $table = 'contas_receber';

    public const STATUS_PAGO = 'Pago';

    public const STATUS_PENDENTE = 'Pendente';

    public const STATUS_VENCIDO = 'Vencido';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'charge_id',
        'client_id',
        'descricao',
        'valor',
        'data_vencimento',
        'status',
        'forma_pagamento',
        'data_pagamento',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'data_vencimento' => 'date',
            'data_pagamento' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, ContaReceber>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Client, ContaReceber>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Charge, ContaReceber>
     */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    public function isOverduePending(): bool
    {
        return $this->status === self::STATUS_PENDENTE
            && $this->data_vencimento->lt(now()->startOfDay());
    }

    public function effectiveStatus(): string
    {
        if ($this->status === self::STATUS_PAGO) {
            return self::STATUS_PAGO;
        }
        if ($this->isOverduePending()) {
            return self::STATUS_VENCIDO;
        }

        return $this->status === self::STATUS_VENCIDO ? self::STATUS_VENCIDO : self::STATUS_PENDENTE;
    }
}
