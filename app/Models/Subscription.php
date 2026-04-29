<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    /** @use HasFactory<\Database\Factories\SubscriptionFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (Subscription $subscription) {
            if ($subscription->user) {
                $subscription->user->notify(new \App\Notifications\AppNotification(
                    'Nova assinatura',
                    "O cliente " . ($subscription->client->name ?? 'N/A') . " iniciou uma nova assinatura " . self::planLabel($subscription->plan) . " de R$ " . number_format($subscription->amount, 2, ',', '.'),
                    'subscription_created',
                    route('assinaturas.index')
                ));
            }
        });

        static::updated(function (Subscription $subscription) {
            if ($subscription->isDirty('status')) {
                $status = self::statusLabel($subscription->status);
                if ($subscription->user) {
                    $subscription->user->notify(new \App\Notifications\AppNotification(
                        'Status de assinatura alterado',
                        "A assinatura do cliente " . ($subscription->client->name ?? 'N/A') . " agora está {$status}.",
                        'subscription_updated',
                        route('assinaturas.index')
                    ));
                }
            }
        });
    }

    public const PLAN_SEMANAL = 'semanal';

    public const PLAN_MENSAL = 'mensal';

    public const PLAN_ANUAL = 'anual';

    public const STATUS_ATIVA = 'ativa';

    public const STATUS_PAUSADA = 'pausada';

    public const STATUS_CANCELADA = 'cancelada';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'plano_id',
        'client_id',
        'plan',
        'amount',
        'next_charge_date',
        'status',
        'recurrence_frequency',
        'total_cycles',
        'due_day',
        'clientbase_recurrence_uuid',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'next_charge_date' => 'date',
            'total_cycles' => 'integer',
            'due_day' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, Subscription>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Client, Subscription>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Plano, Subscription>
     */
    public function plano(): BelongsTo
    {
        return $this->belongsTo(Plano::class, 'plano_id');
    }

    /**
     * Valor recorrente normalizado para mensal (MRR).
     */
    public function monthlyNormalizedAmount(): float
    {
        $a = (float) $this->amount;

        return match ($this->plan) {
            self::PLAN_SEMANAL => round($a * 52 / 12, 2),
            self::PLAN_MENSAL => $a,
            self::PLAN_ANUAL => round($a / 12, 2),
            default => 0.0,
        };
    }

    public static function planLabel(string $plan): string
    {
        return match ($plan) {
            self::PLAN_SEMANAL => 'Semanal',
            self::PLAN_MENSAL => 'Mensal',
            self::PLAN_ANUAL => 'Anual',
            default => $plan,
        };
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_ATIVA => 'Ativa',
            self::STATUS_PAUSADA => 'Pausada',
            self::STATUS_CANCELADA => 'Cancelada',
            default => $status,
        };
    }

    /**
     * Frequência no vocabulário da API (tag Recurrences / product_links recorrentes).
     *
     * @see https://api.clientbase.com.br/doc#tag/Recurrences
     */
    public static function clientBaseFrequencyFromPlan(string $plan): string
    {
        return match ($plan) {
            self::PLAN_SEMANAL => 'weekly',
            self::PLAN_MENSAL => 'monthly',
            self::PLAN_ANUAL => 'yearly',
            default => 'monthly',
        };
    }

    public static function recurrenceFrequencyLabel(?string $frequency): string
    {
        return match ($frequency) {
            'weekly' => 'Semanal (weekly)',
            'monthly' => 'Mensal (monthly)',
            'quarterly' => 'Trimestral (quarterly)',
            'yearly' => 'Anual (yearly)',
            default => $frequency ?? '—',
        };
    }

    public function currentCycleNumber(): int
    {
        $total = (int) ($this->total_cycles ?? 0);
        if ($total <= 0) {
            return 1;
        }

        $startedAt = $this->created_at?->copy()->startOfDay();
        if ($startedAt === null) {
            return 1;
        }

        $today = now()->startOfDay();
        $frequency = $this->recurrence_frequency ?: self::clientBaseFrequencyFromPlan((string) $this->plan);

        $elapsed = match ($frequency) {
            'weekly' => $startedAt->diffInWeeks($today),
            'quarterly' => intdiv($startedAt->diffInMonths($today), 3),
            'yearly' => $startedAt->diffInYears($today),
            default => $startedAt->diffInMonths($today),
        };

        return max(1, min($total, $elapsed + 1));
    }

    public function cycleProgressLabel(): string
    {
        $total = (int) ($this->total_cycles ?? 0);
        if ($total <= 0) {
            return '1/1';
        }

        return $this->currentCycleNumber().'/'.$total;
    }

    public function billingStatusLabel(): string
    {
        if ($this->status === self::STATUS_CANCELADA) {
            return 'Cancelada';
        }
        if ($this->status === self::STATUS_PAUSADA) {
            return 'Pausada';
        }

        $next = $this->next_charge_date?->copy()->startOfDay();
        if ($next === null) {
            return 'Sem vencimento';
        }

        $today = now()->startOfDay();
        if ($next->lt($today)) {
            return 'Atrasada';
        }
        if ($next->equalTo($today)) {
            return 'Vence hoje';
        }

        return 'Em dia';
    }

    public function recurringInvoiceUrl(): ?string
    {
        $uuid = trim((string) ($this->clientbase_recurrence_uuid ?? ''));
        if ($uuid === '') {
            return null;
        }

        $apiBase = (string) config('services.clientbase.base_url', 'https://api.clientbase.com.br');
        $host = parse_url($apiBase, PHP_URL_HOST);
        $portalHost = is_string($host) && $host !== '' ? preg_replace('/^api\./', 'portal.', $host) : null;
        if (! is_string($portalHost) || $portalHost === '') {
            $portalHost = 'portal.basedeclientes.com.br';
        }

        return 'https://'.$portalHost.'/checkout/'.$uuid;
    }
}
