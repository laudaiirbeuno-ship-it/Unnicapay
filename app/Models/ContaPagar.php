<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContaPagar extends Model
{
    protected $table = 'contas_pagar';

    public const STATUS_PAGO = 'Pago';

    public const STATUS_PENDENTE = 'Pendente';

    public const STATUS_VENCIDO = 'Vencido';

    public const CAT_SERVICO = 'Serviço';

    public const CAT_PRODUTO = 'Produto';

    public const CAT_OUTRO = 'Outro';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'clientbase_accounts_payable_uuid',
        'fornecedor',
        'document_number',
        'supplier_document',
        'descricao',
        'notes',
        'valor',
        'discount_amount',
        'interest_amount',
        'data_vencimento',
        'status',
        'data_pagamento',
        'payment_method',
        'categoria',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'interest_amount' => 'decimal:2',
            'data_vencimento' => 'date',
            'data_pagamento' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, ContaPagar>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
