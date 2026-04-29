<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Charge extends Model
{
    /** @use HasFactory<\Database\Factories\ChargeFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Charge $charge) {
            // Gerar token público único para checkout customizado
            if (blank($charge->public_token)) {
                $charge->public_token = Str::random(64);
            }
        });

        static::created(function (Charge $charge) {
            if ($charge->user) {
                $charge->user->notify(new \App\Notifications\AppNotification(
                    'Nova cobrança',
                    "Uma nova cobrança no valor de R$ " . number_format($charge->amount, 2, ',', '.') . " foi criada para o cliente " . ($charge->client->name ?? 'N/A'),
                    'charge_created',
                    route('cobrancas.index')
                ));
            }
        });

        static::updated(function (Charge $charge) {
            if ($charge->isDirty('status') && $charge->status === self::STATUS_PAGO) {
                if ($charge->user) {
                    $charge->user->notify(new \App\Notifications\AppNotification(
                        'Fatura paga',
                        "A fatura do cliente " . ($charge->client->name ?? 'N/A') . " no valor de R$ " . number_format($charge->amount, 2, ',', '.') . " foi paga.",
                        'invoice_paid',
                        route('cobrancas.index')
                    ));
                }
            }
        });
    }

    public const STATUS_PAGO = 'Pago';

    public const STATUS_PENDENTE = 'Pendente';

    public const STATUS_VENCIDO = 'Vencido';

    public const FIRST_PAYMENT_DELAY_NONE = 'none';

    public const FIRST_PAYMENT_DELAY_30_DAYS = 'first_in_30_days';

    public const FIRST_PAYMENT_DELAY_CUSTOM = 'custom_date';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'client_id',
        'amount',
        'first_amount',
        'first_payment_delay_mode',
        'first_payment_custom_date',
        'status',
        'category',
        'issued_at',
        'due_date',
        'paid_at',
        'payment_method',
        'collection_reminder_stage',
        'collection_last_reminder_at',
        'clientbase_product_link_uuid',
        'clientbase_checkout_url',
        'clientbase_payment_uuid',
        'public_token',
        'public_checkout_url',
        'use_custom_checkout',
        'charge_kind',
        'recurrence_frequency',
        'recurrence_total_cycles',
        'title',
        'description',
        'open_count',
        'send_customer_welcome',
        'interest_policy',
        'discount_policy',
        'billing_description',
        'message',
        'custom_output_url',
        'quantity',
        'enable_customer_select_quantity',
        'quantity_default',
        'tags',
        'subdomain',
        'cupom',
        'bonus_policy',
        'nfse_policy',
        'limit_days_for_payment',
        'due_day',
        'due_type',
        'prorated_charge',
        'external_reference',
        'fine_percent',
        'interest_percent_month',
        'on_time_discount_percent',
        'serasa_negativation_enabled',
        'serasa_negativation_after_days',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'first_amount' => 'decimal:2',
            'issued_at' => 'date',
            'due_date' => 'date',
            'first_payment_custom_date' => 'date',
            'paid_at' => 'date',
            'collection_reminder_stage' => 'integer',
            'collection_last_reminder_at' => 'datetime',
            'recurrence_total_cycles' => 'integer',
            'open_count' => 'integer',
            'send_customer_welcome' => 'boolean',
            'quantity' => 'integer',
            'enable_customer_select_quantity' => 'boolean',
            'quantity_default' => 'integer',
            'limit_days_for_payment' => 'integer',
            'due_day' => 'integer',
            'prorated_charge' => 'boolean',
            'serasa_negativation_enabled' => 'boolean',
            'serasa_negativation_after_days' => 'integer',
            'fine_percent' => 'decimal:3',
            'interest_percent_month' => 'decimal:3',
            'on_time_discount_percent' => 'decimal:3',
        ];
    }

    /**
     * @return BelongsTo<User, Charge>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Client, Charge>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return HasOne<ContaReceber, Charge>
     */
    public function contaReceber(): HasOne
    {
        return $this->hasOne(ContaReceber::class);
    }

    public function isOverduePending(): bool
    {
        return $this->status === self::STATUS_PENDENTE
            && $this->due_date->lt(now()->startOfDay());
    }

    public function countsAsDelinquent(): bool
    {
        return $this->status === self::STATUS_VENCIDO || $this->isOverduePending();
    }
}
