<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Espelho da subconta ClientBase (customer UUID na conta MASTER) por utilizador Unnicapay.
 */
class ClientbaseAccount extends Model
{
    protected $fillable = [
        'user_id',
        'customer_uuid',
        'status',
        'customer_record_json',
        'customer_record_synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'customer_record_json' => 'array',
            'customer_record_synced_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, ClientbaseAccount>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
