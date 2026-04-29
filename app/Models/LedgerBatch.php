<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Agrupamento imutável de lançamentos contabilísticos (partidas dobradas).
 */
class LedgerBatch extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'uuid',
        'idempotency_key',
        'actor_user_id',
        'source',
        'metadata',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, LedgerBatch>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * @return HasMany<LedgerEntry, LedgerBatch>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class, 'batch_id')->orderBy('sequence');
    }
}
