<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Linha de ledger imutável (nunca atualizar ou apagar em produção).
 */
class LedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'batch_id',
        'sequence',
        'user_id',
        'bucket',
        'debit',
        'credit',
        'reference_type',
        'reference_id',
        'memo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<LedgerBatch, LedgerEntry>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(LedgerBatch::class, 'batch_id');
    }

    /**
     * @return BelongsTo<User, LedgerEntry>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
