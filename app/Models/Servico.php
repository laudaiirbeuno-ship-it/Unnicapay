<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Servico extends Model
{
    /** @use HasFactory<\Database\Factories\ServicoFactory> */
    use HasFactory;

    protected $table = 'servicos';

    protected static function booted(): void
    {
        static::created(function (Servico $servico) {
            if ($servico->user) {
                $servico->user->notify(new \App\Notifications\AppNotification(
                    'Novo serviço',
                    "O serviço {$servico->nome} foi criado com sucesso.",
                    'service_created',
                    route('meus-servicos.index')
                ));
            }
        });
    }

    public const STATUS_ATIVO = 'ativo';

    public const STATUS_INATIVO = 'inativo';

    public const FIRST_PAYMENT_DELAY_NONE = 'none';

    public const FIRST_PAYMENT_DELAY_30_DAYS = 'first_in_30_days';

    public const FIRST_PAYMENT_DELAY_CUSTOM = 'custom_date';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nome',
        'description',
        'sku',
        'duracao_estimada_minutos',
        'valor',
        'status',
        'clientbase_product_uuid',
        'has_adhesion_fee',
        'adhesion_fee',
        'first_payment_delay_mode',
        'first_payment_custom_date',
        'redirect_after_payment_url',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'duracao_estimada_minutos' => 'integer',
            'has_adhesion_fee' => 'boolean',
            'adhesion_fee' => 'decimal:2',
            'first_payment_custom_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, Servico>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_ATIVO => 'Ativo',
            self::STATUS_INATIVO => 'Inativo',
            default => $status,
        };
    }
}
