<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Idempotência de webhooks ClientBase (entrega at-least-once).
 */
class ClientbaseWebhookEvent extends Model
{
    protected $fillable = [
        'event_id',
        'event_name',
        'processed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
        ];
    }
}
