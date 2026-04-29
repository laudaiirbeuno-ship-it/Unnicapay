<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerasaNegativationRequest extends Model
{
    public const STATUS_REGISTRADO = 'registrado';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'client_id',
        'contract_reference',
        'debt_amount',
        'debt_description',
        'snapshot_oldest_due_date',
        'snapshot_overdue_invoice_count',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'debt_amount' => 'decimal:2',
            'snapshot_oldest_due_date' => 'date',
            'snapshot_overdue_invoice_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, SerasaNegativationRequest>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Client, SerasaNegativationRequest>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
