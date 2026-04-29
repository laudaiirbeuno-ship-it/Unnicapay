<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Saque extends Model
{
    protected static function booted(): void
    {
        static::created(function (Saque $saque) {
            // Notificar SuperAdmins sobre nova solicitação de saque
            $superAdmins = User::whereHas('role', function($q) {
                $q->where('name', Role::SUPERADMIN);
            })->get();

            foreach ($superAdmins as $admin) {
                $admin->notify(new \App\Notifications\AppNotification(
                    'Nova solicitação de saque',
                    "O usuário {$saque->user->name} solicitou um saque de R$ " . number_format($saque->valor, 2, ',', '.'),
                    'withdrawal_requested',
                    route('financeiro.saques-aprovacao.index')
                ));
            }
        });

        static::updated(function (Saque $saque) {
            if ($saque->isDirty('status') || $saque->isDirty('approval_status')) {
                $status = self::statusLabel($saque->status);
                if ($saque->user) {
                    $saque->user->notify(new \App\Notifications\AppNotification(
                        'Atualização de saque',
                        "Seu saque de R$ " . number_format($saque->valor, 2, ',', '.') . " agora está com status: {$status}.",
                        'withdrawal_updated',
                        route('saques.index')
                    ));
                }
            }
        });
    }

    public const STATUS_SOLICITADO = 'solicitado';

    public const STATUS_PROCESSANDO = 'processando';

    public const STATUS_CONCLUIDO = 'concluido';

    public const STATUS_RECUSADO = 'recusado';

    public const APPROVAL_PENDENTE = 'pendente';

    public const APPROVAL_APROVADO = 'aprovado';

    public const APPROVAL_RECUSADO = 'recusado';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'bank_account_id',
        'valor',
        'destino',
        'clientbase_transfer_ref',
        'status',
        'approval_status',
        'liquidar_em',
        'approved_at',
        'approved_by_user_id',
        'rejected_at',
        'rejected_by_user_id',
        'rejection_reason',
        'risk_score',
        'client_request_id',
        'solicitado_em',
        'concluido_em',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'solicitado_em' => 'datetime',
            'liquidar_em' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'concluido_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, Saque>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<BankAccount, Saque>
     */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /**
     * @return HasMany<Transacao, Saque>
     */
    public function transacoes(): HasMany
    {
        return $this->hasMany(Transacao::class, 'saque_id');
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_SOLICITADO => 'Solicitado',
            self::STATUS_PROCESSANDO => 'Processando',
            self::STATUS_CONCLUIDO => 'Concluído',
            self::STATUS_RECUSADO => 'Recusado',
            default => $status,
        };
    }
}
