<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChargeNotificationLog extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'charge_id',
        'client_id',
        'channel',
        'stage',
        'source',
        'success',
        'error_message',
        'body_preview',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'success' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, ChargeNotificationLog>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Charge, ChargeNotificationLog>
     */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    /**
     * @return BelongsTo<Client, ChargeNotificationLog>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function channelLabel(): string
    {
        return match ($this->channel) {
            'whatsapp' => 'WhatsApp',
            'sms' => 'SMS',
            'email' => 'E-mail',
            default => $this->channel,
        };
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            'regua' => 'Régua automática',
            'manual' => 'Reenvio manual',
            default => $this->source,
        };
    }
}
