<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentSplit extends Model
{
    public $timestamps = false;

    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_ADMIN_REVENDA = 'admin_revenda';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'transaction_id',
        'user_id',
        'source_user_id',
        'role',
        'amount',
        'percentage',
        'released_to_available_at',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'percentage' => 'decimal:4',
            'released_to_available_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Transacao, PaymentSplit>
     */
    public function transacao(): BelongsTo
    {
        return $this->belongsTo(Transacao::class, 'transaction_id');
    }

    /**
     * @return BelongsTo<User, PaymentSplit>
     */
    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, PaymentSplit>
     */
    public function sourceUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'source_user_id');
    }
}
