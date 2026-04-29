<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Saldo interno por tenant (disponível / bloqueado) — ledger complementar à conta MASTER na ClientBase.
 */
class WalletBalance extends Model
{
    protected $fillable = [
        'user_id',
        'available_balance',
        'pending_balance',
        'blocked_balance',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'available_balance' => 'decimal:2',
            'pending_balance' => 'decimal:2',
            'blocked_balance' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, WalletBalance>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
