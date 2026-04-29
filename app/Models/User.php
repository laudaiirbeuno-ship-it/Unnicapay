<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'password',
    'role_id',
    'phone',
    'document',
    'profile_photo_path',
    'ui_theme',
    'accent_color',
    'white_label_logo_path',
    'white_label_name',
    'favicon_path',
    'server_name',
    'server_description',
    'seo_title',
    'seo_description',
    'two_factor_enabled',
    'google_id',
    'documentation_submitted_at',
    'managed_by_user_id',
    'admin_revenda_user_id',
    'gemini_api_key',
    'smsmarket_api_key',
    'smsmarket_sender',
    'documentation_status',
    'documentation_rejection_reason',
    'smtp_host',
    'smtp_port',
    'smtp_encryption',
    'smtp_username',
    'smtp_password',
    'smtp_from_email',
    'smtp_from_name',
    'whatsapp_session_name',
    'whatsapp_connected_at',
    'google_oauth_enabled',
    'google_client_id',
    'google_client_secret',
    'integration_gemini_online',
    'integration_sms_online',
    'integration_smtp_online',
    'integration_whatsapp_online',
    'integration_google_online',
    'allow_payment_pix',
    'allow_payment_cartao',
    'allow_payment_boleto',
    'allow_payment_ted',
    'allow_payment_cliente_escolhe',
    'allow_payment_bolepix',
    'allow_charge_type_unica',
    'allow_charge_type_recorrente',
    'allow_charge_type_parcelamento',
    'allow_charge_type_carne',
    'allow_charge_type_link_pagamento',
    'allow_charge_type_crediario',
    'collection_sequence',
    'collection_message_1',
    'collection_message_2',
    'collection_message_3',
    'notify_charge_whatsapp',
    'notify_charge_sms',
    'notify_charge_email',
    'clientbase_api_token',
    'integration_clientbase_enabled',
    'integration_clientbase_online',
    'clientbase_customer_group_uuid',
    'clientbase_product_uuid',
    'clientbase_customer_uuid',
    'clientbase_merchant_balance_record',
    'clientbase_merchant_balance_synced_at',
    'split_commission_mode',
    'split_commission_percent',
    'split_commission_fixed',
    'enable_negativacao_serasa',
    'enable_juros_mora',
    'enable_multa_atraso',
    'enable_desconto_pagamento_dia',
    'dias_negativacao_serasa',
    'juros_mora_percentual',
    'multa_atraso_percentual',
    'desconto_pagamento_dia_percentual',
    'invoice_accent_color',
    'invoice_footer_message',
    'invoice_show_payer_details',
    'invoice_show_dates',
    'invoice_show_payment_methods',
])]
#[Hidden(['password', 'remember_token', 'gemini_api_key', 'smsmarket_api_key', 'smtp_password', 'google_client_secret', 'clientbase_api_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::created(function (User $user): void {
            // Notificar SuperAdmins sobre novo comerciante
            if ($user->isComerciante()) {
                $superAdmins = User::whereHas('role', function($q) {
                    $q->where('name', Role::SUPERADMIN);
                })->get();

                foreach ($superAdmins as $admin) {
                    $admin->notify(new \App\Notifications\AppNotification(
                        'Novo comerciante',
                        "O comerciante {$user->name} acabou de se cadastrar.",
                        'merchant_created',
                        route('comerciante.index')
                    ));
                }
            }

            if ($user->role_id !== null) {
                return;
            }
            // Registo público / Google definem COMERCIANTE explicitamente; CLIENTE é só login de portal criado pelo painel (role_id obrigatório).
            $roleId = Role::query()->where('name', Role::COMERCIANTE)->value('id');
            if ($roleId !== null) {
                $user->role_id = $roleId;
            }
        });

        static::created(function (User $user): void {
            WalletBalance::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['available_balance' => 0, 'pending_balance' => 0, 'blocked_balance' => 0]
            );
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_enabled' => 'boolean',
            'documentation_submitted_at' => 'datetime',
            'google_oauth_enabled' => 'boolean',
            'whatsapp_connected_at' => 'datetime',
            'integration_gemini_online' => 'boolean',
            'integration_sms_online' => 'boolean',
            'integration_smtp_online' => 'boolean',
            'integration_whatsapp_online' => 'boolean',
            'integration_google_online' => 'boolean',
            'allow_payment_pix' => 'boolean',
            'allow_payment_cartao' => 'boolean',
            'allow_payment_boleto' => 'boolean',
            'allow_payment_ted' => 'boolean',
            'allow_payment_cliente_escolhe' => 'boolean',
            'allow_payment_bolepix' => 'boolean',
            'allow_charge_type_unica' => 'boolean',
            'allow_charge_type_recorrente' => 'boolean',
            'allow_charge_type_parcelamento' => 'boolean',
            'allow_charge_type_carne' => 'boolean',
            'allow_charge_type_link_pagamento' => 'boolean',
            'allow_charge_type_crediario' => 'boolean',
            'notify_charge_whatsapp' => 'boolean',
            'notify_charge_sms' => 'boolean',
            'notify_charge_email' => 'boolean',
            'clientbase_api_token' => 'encrypted',
            'integration_clientbase_enabled' => 'boolean',
            'integration_clientbase_online' => 'boolean',
            'clientbase_merchant_balance_record' => 'array',
            'clientbase_merchant_balance_synced_at' => 'datetime',
            'split_commission_percent' => 'decimal:4',
            'split_commission_fixed' => 'decimal:2',
            'enable_negativacao_serasa' => 'boolean',
            'enable_juros_mora' => 'boolean',
            'enable_multa_atraso' => 'boolean',
            'enable_desconto_pagamento_dia' => 'boolean',
            'dias_negativacao_serasa' => 'integer',
            'juros_mora_percentual' => 'decimal:2',
            'multa_atraso_percentual' => 'decimal:2',
            'desconto_pagamento_dia_percentual' => 'decimal:2',
            'invoice_show_payer_details' => 'boolean',
            'invoice_show_dates' => 'boolean',
            'invoice_show_payment_methods' => 'boolean',
        ];
    }

    public function hasEnabledChargeMethodsForClientBase(): bool
    {
        return $this->allow_payment_pix || $this->allow_payment_cartao || $this->allow_payment_boleto || $this->allow_payment_bolepix;
    }

    /**
     * Sincronização de cobranças na ClientBase: o usuário deve ter seu próprio token configurado.
     * Cada comerciante gerencia suas próprias credenciais na ClientBase.
     */
    public function canSyncChargesToClientBase(): bool
    {
        if (! $this->hasEnabledChargeMethodsForClientBase()) {
            return false;
        }

        $token = trim((string) ($this->clientbase_api_token ?? ''));
        return $token !== '' && $this->integration_clientbase_enabled === true;
    }

    /**
     * Contas a pagar (Accounts Payable) na ClientBase: usuário com token + UUID do contacto (customer).
     *
     * @see https://api.clientbase.com.br/doc#tag/Accounts-Payable
     */
    public function canSyncAccountsPayableToClientBase(): bool
    {
        $token = trim((string) ($this->clientbase_api_token ?? ''));
        if ($token === '') {
            return false;
        }

        return filled($this->clientbase_customer_uuid);
    }

    public function resolvedClientBaseCustomerGroupUuid(): ?string
    {
        if ($this->isSuperAdmin()) {
            $v = $this->clientbase_customer_group_uuid ?: config('services.clientbase.default_customer_group_uuid');

            return is_string($v) && $v !== '' ? $v : null;
        }

        $v = config('services.clientbase.default_customer_group_uuid');
        return is_string($v) && $v !== '' ? $v : null;
    }

    /**
     * Produto da ClientBase a associar aos links de cobrança (`product_uuid` / billing_items).
     *
     * @see https://api.clientbase.com.br/doc#tag/Products
     */
    public function resolvedClientBaseProductUuid(): ?string
    {
        if ($this->isSuperAdmin()) {
            $v = $this->clientbase_product_uuid ?: config('services.clientbase.default_product_uuid');

            return is_string($v) && $v !== '' ? $v : null;
        }

        $v = config('services.clientbase.default_product_uuid');
        return is_string($v) && $v !== '' ? $v : null;
    }

    public function hasSentDocumentationForReview(): bool
    {
        return $this->documentation_submitted_at !== null;
    }

    /**
     * Obrigação de enviar dados + contrato social antes de usar o painel: só para {@see self::isComerciante()}.
     */
    public function mustSubmitMerchantDocumentation(): bool
    {
        return $this->isComerciante() && ! $this->hasSentDocumentationForReview();
    }

    public function canAccessAppFeatures(): bool
    {
        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return true;
        }

        if (! $this->isComerciante()) {
            return true;
        }

        return $this->hasSentDocumentationForReview();
    }

    /**
     * @return HasOne<ClientbaseAccount>
     */
    public function clientbaseAccount(): HasOne
    {
        return $this->hasOne(ClientbaseAccount::class);
    }

    /**
     * Contas bancárias registadas localmente (espelho após POST na ClientBase — ver migration `bank_accounts`).
     *
     * @return HasMany<BankAccount, User>
     */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    /**
     * @return HasOne<WalletBalance>
     */
    public function walletBalance(): HasOne
    {
        return $this->hasOne(WalletBalance::class);
    }

    /**
     * @return BelongsTo<Role, User>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Utilizador da empresa que criou esta conta de portal (cliente convidado).
     *
     * @return BelongsTo<User, User>
     */
    public function managedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'managed_by_user_id');
    }

    /**
     * Revendedor (admin revenda) responsável por este comerciante, quando aplicável.
     *
     * @return BelongsTo<User, User>
     */
    public function adminRevenda(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_revenda_user_id');
    }

    /**
     * Comerciantes vinculados a este admin revenda.
     *
     * @return HasMany<User, User>
     */
    public function comerciantesNaRede(): HasMany
    {
        return $this->hasMany(User::class, 'admin_revenda_user_id');
    }

    /**
     * Registo de cliente CRM associado a esta conta de login (se existir).
     */
    public function portalClientRecord(): HasOne
    {
        return $this->hasOne(Client::class, 'portal_user_id');
    }

    /**
     * @return HasMany<Client, User>
     */
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    /**
     * @return HasOne<Company, User>
     */
    public function company(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    /**
     * @return HasMany<LoginHistory, User>
     */
    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    /**
     * @return HasMany<ChargeNotificationLog, User>
     */
    public function chargeNotificationLogs(): HasMany
    {
        return $this->hasMany(ChargeNotificationLog::class);
    }

    /**
     * Comissões de split recebidas por este utilizador.
     *
     * @return HasMany<PaymentSplit, User>
     */
    public function paymentSplitsReceived(): HasMany
    {
        return $this->hasMany(PaymentSplit::class, 'user_id');
    }

    public function hasRole(string ...$names): bool
    {
        if (! $this->relationLoaded('role') && $this->role_id !== null) {
            $this->load('role');
        }

        return $this->role !== null && in_array($this->role->name, $names, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPERADMIN);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::SUPERADMIN, Role::ADMIN_REVENDA);
    }

    public function isAdminRevenda(): bool
    {
        return $this->hasRole(Role::ADMIN_REVENDA);
    }

    /**
     * Login de portal CRM (cliente final do comerciante) — não deve aceder ao painel administrativo.
     */
    public function isPortalCliente(): bool
    {
        if ($this->managed_by_user_id === null) {
            return false;
        }

        return $this->hasRole(Role::CLIENTE, Role::CLIENTE_FINAL);
    }

    /**
     * Painel de cobranças / CRM (comerciante, superadmin ou admin revenda).
     */
    public function canAccessMerchantPainel(): bool
    {
        if ($this->isPortalCliente()) {
            return false;
        }

        return $this->isSuperAdmin() || $this->isAdminRevenda() || $this->isComerciante();
    }

    /**
     * Carteira própria: superadmin, administrador de revenda ou comerciante (isolamento por user_id).
     * Clientes de portal nunca operam saldo interno.
     */
    public function canOperateOwnFinancialWallet(): bool
    {
        if ($this->isPortalCliente()) {
            return false;
        }

        return $this->isSuperAdmin() || $this->isAdminRevenda() || $this->isComerciante();
    }

    /**
     * RBAC: superadmin tem acesso implícito a todas as permissões.
     */
    public function hasPermission(string $slug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $this->loadMissing('role.permissions');

        return $this->role?->permissions->contains('slug', $slug) ?? false;
    }

    /**
     * Conta de painel com papel COMERCIANTE (registo próprio), não login de portal CRM (CLIENTE / CLIENTE_FINAL com gestor).
     */
    public function isComerciante(): bool
    {
        if ($this->managed_by_user_id !== null) {
            return false;
        }

        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return false;
        }

        return $this->hasRole(Role::COMERCIANTE);
    }

    /**
     * @return array{client_id:?string, client_secret:?string}
     */
    public static function platformGoogleOAuthCredentials(): array
    {
        $owner = null;
        $canQueryRoleBasedOwner = Schema::hasTable('users')
            && Schema::hasTable('roles')
            && Schema::hasColumn('users', 'role_id')
            && Schema::hasColumn('users', 'google_oauth_enabled')
            && Schema::hasColumn('users', 'google_client_id')
            && Schema::hasColumn('users', 'google_client_secret');

        if ($canQueryRoleBasedOwner) {
            try {
                $owner = static::query()
                    ->where('google_oauth_enabled', true)
                    ->whereNotNull('google_client_id')
                    ->whereNotNull('google_client_secret')
                    ->whereHas('role', fn ($q) => $q->where('name', Role::SUPERADMIN))
                    ->orderBy('id')
                    ->first();
            } catch (\Throwable) {
                $owner = null;
            }
        }

        if ($owner !== null) {
            return [
                'client_id' => $owner->google_client_id,
                'client_secret' => $owner->google_client_secret,
            ];
        }

        return [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
        ];
    }

    public static function isPlatformGoogleOAuthEnabled(): bool
    {
        $credentials = static::platformGoogleOAuthCredentials();

        return is_string($credentials['client_id']) && $credentials['client_id'] !== ''
            && is_string($credentials['client_secret']) && $credentials['client_secret'] !== '';
    }

    /**
     * @return list<string>
     */
    public function enabledChargeMethods(): array
    {
        $enabled = [];
        if ($this->allow_payment_pix) {
            $enabled[] = 'PIX';
        }
        if ($this->allow_payment_cartao) {
            $enabled[] = 'Cartão';
        }
        if ($this->allow_payment_boleto) {
            $enabled[] = 'Boleto';
        }
        if ($this->allow_payment_ted) {
            $enabled[] = 'TED';
        }
        if ($this->allow_payment_bolepix) {
            $enabled[] = 'BolePix';
        }
        if ($this->allow_payment_cliente_escolhe) {
            $enabled[] = 'Cliente escolhe';
        }

        return $enabled;
    }

    /**
     * @return array<string,string>
     */
    public static function chargeMethodLabels(): array
    {
        return [
            'PIX' => 'PIX',
            'Cartão' => 'Cartão de crédito',
            'Boleto' => 'Boleto',
            'TED' => 'Transferência TED',
            'BolePix' => 'BolePix (boleto com QR Code PIX)',
            'Cliente escolhe' => 'Cliente escolhe na fatura',
        ];
    }

    /**
     * @return list<string>
     */
    public function enabledChargeTypes(): array
    {
        $enabled = [];

        if ($this->allow_charge_type_unica) {
            $enabled[] = 'unica';
        }
        if ($this->allow_charge_type_recorrente) {
            $enabled[] = 'recorrente';
        }
        if ($this->allow_charge_type_parcelamento) {
            $enabled[] = 'parcelamento';
        }
        if ($this->allow_charge_type_carne) {
            $enabled[] = 'carne';
        }
        if ($this->allow_charge_type_link_pagamento) {
            $enabled[] = 'link_pagamento';
        }
        if ($this->allow_charge_type_crediario) {
            $enabled[] = 'crediario';
        }

        return $enabled;
    }

    /**
     * @return array<string,string>
     */
    public static function chargeTypeLabels(): array
    {
        return [
            'unica' => 'Cobrança única',
            'recorrente' => 'Cobrança recorrente',
            'parcelamento' => 'Parcelamento',
            'carne' => 'Carnê',
            'link_pagamento' => 'Link de Pagamento',
            'crediario' => 'Crediário',
        ];
    }

    /**
     * @return list<non-empty-string>
     */
    public function enabledChargeNotificationChannels(): array
    {
        $out = [];
        if ($this->notify_charge_whatsapp) {
            $out[] = 'whatsapp';
        }
        if ($this->notify_charge_sms) {
            $out[] = 'sms';
        }
        if ($this->notify_charge_email) {
            $out[] = 'email';
        }

        return $out;
    }
}
