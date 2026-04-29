<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plano extends Model
{
    /** @use HasFactory<\Database\Factories\PlanoFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (Plano $plano) {
            if ($plano->user) {
                $plano->user->notify(new \App\Notifications\AppNotification(
                    'Novo plano',
                    "O plano {$plano->nome} foi criado com sucesso.",
                    'plan_created',
                    route('meus-planos.index')
                ));
            }
        });
    }

    public const TIPO_SEMANAL = 'semanal';

    public const TIPO_MENSAL = 'mensal';

    public const TIPO_ANUAL = 'anual';

    public const STATUS_ATIVO = 'ativo';

    public const STATUS_INATIVO = 'inativo';

    /**
     * @var list<string>
     */
    public const FIRST_PAYMENT_DELAY_NONE = 'none';

    public const FIRST_PAYMENT_DELAY_30_DAYS = 'first_in_30_days';

    public const FIRST_PAYMENT_DELAY_CUSTOM = 'custom_date';

    protected $fillable = [
        'user_id',
        'nome',
        'description',
        'sku',
        'tipo',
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
            'has_adhesion_fee' => 'boolean',
            'adhesion_fee' => 'decimal:2',
            'first_payment_custom_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, Plano>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Subscription, Plano>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plano_id');
    }

    public static function tipoLabel(string $tipo): string
    {
        return match ($tipo) {
            self::TIPO_SEMANAL => 'Semanal',
            self::TIPO_MENSAL => 'Mensal',
            self::TIPO_ANUAL => 'Anual',
            default => $tipo,
        };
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
