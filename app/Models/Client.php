<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cliente CRM do comerciante: `user_id` é sempre o dono da conta (quem gere o catálogo).
 * As cobranças (`charges.client_id`) só podem referenciar clientes em que `clients.user_id`
 * coincide com o utilizador autenticado — cada comerciante tem o seu próprio conjunto de contactos.
 *
 * @see \App\Http\Requests\StoreChargeRequest
 */
class Client extends Model
{
    /** @use HasFactory<\Database\Factories\ClientFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (Client $client) {
            if ($client->user) {
                $client->user->notify(new \App\Notifications\AppNotification(
                    'Novo cliente',
                    "O cliente {$client->name} foi cadastrado com sucesso.",
                    'client_created',
                    route('clientes.index')
                ));
            }
        });
    }

    protected $fillable = [
        'user_id',
        'portal_user_id',
        'name',
        'email',
        'phone',
        'document',
        'street',
        'number',
        'complement',
        'neighborhood',
        'city',
        'state',
        'zip_code',
        'clientbase_uuid',
    ];

    /**
     * @return BelongsTo<User, Client>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Conta de utilizador com acesso ao painel (login) associada a este cliente.
     *
     * @return BelongsTo<User, Client>
     */
    public function portalUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'portal_user_id');
    }

    /**
     * @return HasMany<Charge, Client>
     */
    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }

    /**
     * @return HasMany<Subscription, Client>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return HasMany<Inadimplencia, Client>
     */
    public function inadimplencias(): HasMany
    {
        return $this->hasMany(Inadimplencia::class);
    }

    /**
     * @return HasMany<SerasaNegativationRequest, Client>
     */
    public function serasaNegativationRequests(): HasMany
    {
        return $this->hasMany(SerasaNegativationRequest::class);
    }

    /**
     * Cobranças que tornam o cliente inadimplente (vencida ou pendente em atraso).
     *
     * @return Builder<Charge>
     */
    public function delinquentChargesQuery(): Builder
    {
        return $this->charges()
            ->where(function (Builder $q): void {
                $q->where('status', Charge::STATUS_VENCIDO)
                    ->orWhere(function (Builder $q2): void {
                        $q2->where('status', Charge::STATUS_PENDENTE)
                            ->whereDate('due_date', '<', now()->toDateString());
                    });
            });
    }

    public function isInadimplente(): bool
    {
        return $this->delinquentChargesQuery()->exists();
    }

    public function statusLabel(): string
    {
        return $this->isInadimplente() ? 'Inadimplente' : 'Ativo';
    }
}

