<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePaymentSplitSettingsRequest;
use App\Http\Requests\ProfileCompanyUpdateRequest;
use App\Http\Requests\ProfileCustomizationUpdateRequest;
use App\Http\Requests\ProfileIntegrationsUpdateRequest;
use App\Http\Requests\ProfilePersonalUpdateRequest;
use App\Models\ChargeNotificationLog;
use App\Models\Charge;
use App\Models\PaymentSplit;
use App\Http\Requests\StoreProfileBankAccountRequest;
use App\Models\BankAccount;
use App\Services\Analytics\MerchantChartAnalyticsService;
use App\Services\ClientBase\ClientBaseService;
use App\Services\SmsMarketSmsSender;
use Illuminate\Support\Arr;
use App\Services\WppconnectClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Pagination\LengthAwarePaginator;

class ProfileController extends Controller
{
    public function __construct(
        private readonly WppconnectClient $wppconnectClient,
        private readonly ClientBaseService $clientBaseService,
        private readonly SmsMarketSmsSender $smsMarketSmsSender,
    ) {
    }

    public function edit(Request $request): View
    {
        $user = $request->user();
        $invoiceDefaults = $this->defaultInvoiceCustomization();
        $financialDefaults = $this->defaultFinancialPolicy();
        $invoiceChanged = false;
        $financialChanged = false;

        if (! is_string($user->invoice_accent_color) || ! preg_match('/^#[0-9A-Fa-f]{6}$/', $user->invoice_accent_color)) {
            $user->invoice_accent_color = $invoiceDefaults['invoice_accent_color'];
            $invoiceChanged = true;
        }
        if (! is_string($user->invoice_footer_message) || trim($user->invoice_footer_message) === '') {
            $user->invoice_footer_message = $invoiceDefaults['invoice_footer_message'];
            $invoiceChanged = true;
        }
        if ($user->invoice_show_payer_details === null) {
            $user->invoice_show_payer_details = true;
            $invoiceChanged = true;
        }
        if ($user->invoice_show_dates === null) {
            $user->invoice_show_dates = true;
            $invoiceChanged = true;
        }
        if ($user->invoice_show_payment_methods === null) {
            $user->invoice_show_payment_methods = true;
            $invoiceChanged = true;
        }
        if ($invoiceChanged) {
            $user->save();
        }

        if ($user->enable_negativacao_serasa === null) {
            $user->enable_negativacao_serasa = $financialDefaults['enable_negativacao_serasa'];
            $financialChanged = true;
        }
        if ($user->enable_juros_mora === null) {
            $user->enable_juros_mora = $financialDefaults['enable_juros_mora'];
            $financialChanged = true;
        }
        if ($user->enable_multa_atraso === null) {
            $user->enable_multa_atraso = $financialDefaults['enable_multa_atraso'];
            $financialChanged = true;
        }
        if ($user->enable_desconto_pagamento_dia === null) {
            $user->enable_desconto_pagamento_dia = $financialDefaults['enable_desconto_pagamento_dia'];
            $financialChanged = true;
        }
        if ($user->dias_negativacao_serasa === null || (int) $user->dias_negativacao_serasa < 1) {
            $user->dias_negativacao_serasa = $financialDefaults['dias_negativacao_serasa'];
            $financialChanged = true;
        }
        if ($user->juros_mora_percentual === null) {
            $user->juros_mora_percentual = $financialDefaults['juros_mora_percentual'];
            $financialChanged = true;
        }
        if ($user->multa_atraso_percentual === null) {
            $user->multa_atraso_percentual = $financialDefaults['multa_atraso_percentual'];
            $financialChanged = true;
        }
        if ($user->desconto_pagamento_dia_percentual === null) {
            $user->desconto_pagamento_dia_percentual = $financialDefaults['desconto_pagamento_dia_percentual'];
            $financialChanged = true;
        }
        if ($financialChanged) {
            $user->save();
        }

        $collectionChanged = false;
        $sequence = (string) ($user->collection_sequence ?? 'moderada');
        if (! in_array($sequence, ['agressiva', 'moderada', 'amigavel'], true)) {
            $sequence = 'moderada';
            $user->collection_sequence = $sequence;
            $collectionChanged = true;
        }
        $defaultsByStage = $this->defaultCollectionTemplatesBySequence($sequence);
        foreach ([1, 2, 3] as $stage) {
            $field = 'collection_message_'.$stage;
            $current = (string) ($user->{$field} ?? '');
            if (trim($current) === '') {
                $user->{$field} = $defaultsByStage[$stage - 1];
                $collectionChanged = true;
            }
        }
        if ($collectionChanged) {
            $user->save();
        }

        $user->loadMissing('clientbaseAccount');
        $user->company()->firstOrCreate(
            ['user_id' => $user->id],
            ['name' => '']
        );
        $user->load('company');

        $sessions = collect();
        if (config('session.driver') === 'database') {
            $sessions = DB::table('sessions')
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->get();
        }

        $loginHistories = $user->loginHistories()
            ->latest('created_at')
            ->limit(30)
            ->get();

        $notificationLogs = Schema::hasTable('charge_notification_logs')
            ? ChargeNotificationLog::query()
                ->where('user_id', $user->id)
                ->with([
                    'charge:id,amount,due_date,status',
                    'client:id,name',
                ])
                ->latest('created_at')
                ->paginate(25)
                ->withQueryString()
            : new LengthAwarePaginator([], 0, 25, (int) $request->input('page', 1), [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'page',
            ]);

        $activeTab = $request->query('tab', 'dados');
        $allowedTabs = ['dados', 'seguranca', 'empresa', 'personalizacao', 'integracoes', 'contas-bancarias', 'meios-cobranca', 'regua-cobrancas', 'canais-notificacao', 'logs', 'perigo'];
        if ($user->isAdminRevenda()) {
            $allowedTabs = array_values(array_diff($allowedTabs, ['personalizacao', 'meios-cobranca', 'regua-cobrancas', 'canais-notificacao']));
        }
        if ($user->isSuperAdmin()) {
            $idx = array_search('logs', $allowedTabs, true);
            if ($idx !== false) {
                array_splice($allowedTabs, (int) $idx, 0, ['split-pagamento']);
            } else {
                $allowedTabs[] = 'split-pagamento';
            }
        }
        if (! in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'dados';
        }

        $splitTab = null;
        if ($user->isSuperAdmin()) {
            $splitFrom = $request->query('split_from');
            $splitTo = $request->query('split_to');
            $splitQuery = PaymentSplit::query()
                ->where('user_id', $user->id)
                ->with(['sourceUser:id,name,email', 'transacao.charge:id,amount']);
            if (is_string($splitFrom) && $splitFrom !== '') {
                $splitQuery->whereDate('created_at', '>=', $splitFrom);
            }
            if (is_string($splitTo) && $splitTo !== '') {
                $splitQuery->whereDate('created_at', '<=', $splitTo);
            }
            $splitTab = [
                'total_ganho' => PaymentSplit::query()->where('user_id', $user->id)->sum('amount'),
                'paginator' => $splitQuery->orderByDesc('created_at')->paginate(20)->withQueryString(),
                'split_from' => is_string($splitFrom) ? $splitFrom : '',
                'split_to' => is_string($splitTo) ? $splitTo : '',
            ];
        }

        $bankAccountsUi = [
            'available' => filled($user->clientbase_api_token) && $user->integration_clientbase_enabled === true,
            'needs_customer' => ! filled($user->clientbase_customer_uuid),
            'banks' => [],
            'accounts' => [],
            'error' => null,
        ];

        if ($activeTab === 'contas-bancarias' && filled($user->clientbase_api_token) && $user->integration_clientbase_enabled === true) {
            try {
                $bankAccountsUi['banks'] = $this->clientBaseService->listBanksCatalog();
            } catch (\Throwable $e) {
                $bankAccountsUi['error'] = $e->getMessage();
            }
            $bankAccountsUi['accounts'] = $user->bankAccounts()
                ->latest()
                ->get()
                ->map(static function (BankAccount $a): array {
                    return [
                        'id' => $a->id,
                        'uuid' => $a->clientbase_uuid,
                        'bank_code' => $a->bank_code,
                        'agency' => $a->agency,
                        'account' => $a->account,
                        'account_digit' => $a->account_digit,
                        'pix_key' => $a->pix_key,
                    ];
                })
                ->values()
                ->all();
        }

        // REMOVIDO: Dashboard de insights do perfil
        $profileMerchantInsights = null;

        return view('profile.edit', [
            'user' => $user,
            'sessions' => $sessions,
            'loginHistories' => $loginHistories,
            'notificationLogs' => $notificationLogs,
            'activeTab' => $activeTab,
            'bankAccountsUi' => $bankAccountsUi,
            'splitTab' => $splitTab,
            'profileMerchantInsights' => $profileMerchantInsights,
        ]);
    }

    public function updatePaymentSplit(UpdatePaymentSplitSettingsRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403);

        $v = $request->validated();
        $user->split_commission_mode = $v['split_commission_mode'];
        if ($v['split_commission_mode'] === 'percent') {
            $user->split_commission_percent = $v['split_commission_percent'] ?? null;
            $user->split_commission_fixed = null;
        } else {
            $user->split_commission_fixed = $v['split_commission_fixed'] ?? null;
            $user->split_commission_percent = null;
        }
        $user->save();

        return Redirect::route('profile.edit', ['tab' => 'split-pagamento'])->with('status', 'split-settings-updated');
    }

    public function updatePersonal(ProfilePersonalUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if ($request->hasFile('profile_photo')) {
            $this->deletePublicFile($user->profile_photo_path);
            $user->profile_photo_path = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'document' => $validated['document'] ?? null,
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit', ['tab' => 'dados'])->with('status', 'profile-updated');
    }

    public function updateCompany(ProfileCompanyUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $company = $user->company()->firstOrCreate(
            ['user_id' => $user->id],
            ['name' => '']
        );

        $logoPath = $company->logo_path;
        $contratoPath = $company->contrato_social_path;

        if ($request->hasFile('company_logo')) {
            $this->deletePublicFile($company->logo_path);
            $logoPath = $request->file('company_logo')->store('company-logos', 'public');
        }

        if ($request->hasFile('company_contrato_social')) {
            $this->deletePublicFile($company->contrato_social_path);
            $contratoPath = $request->file('company_contrato_social')->store('company-contratos', 'public');
        }

        $company->fill([
            'name' => $request->validated('company_name'),
            'cnpj' => $request->validated('company_cnpj'),
            'address' => $request->validated('company_address'),
            'city' => $request->validated('company_city'),
            'state' => $request->validated('company_state'),
            'logo_path' => $logoPath,
            'contrato_social_path' => $contratoPath,
            'faturamento' => $request->validated('company_faturamento'),
        ]);

        $company->save();

        return Redirect::route('profile.edit', ['tab' => 'empresa'])->with('status', 'company-updated');
    }

    public function updateCustomization(ProfileCustomizationUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdminRevenda()) {
            return Redirect::route('profile.edit', ['tab' => 'dados'])
                ->with('error', 'A personalização da marca global (SEO, nome do servidor) é apenas para o superadministrador. Comerciantes podem ajustar a cor de destaque e logótipo da própria conta.');
        }

        $accent = $request->validated('accent_color') ?? $user->accent_color ?? '#1D4ED8';

        $logoPath = $user->white_label_logo_path;
        if ($request->hasFile('white_label_logo')) {
            $this->deletePublicFile($user->white_label_logo_path);
            $logoPath = $request->file('white_label_logo')->store('white-label-logos', 'public');
        }

        $faviconPath = $user->favicon_path;
        if ($request->hasFile('favicon')) {
            $this->deletePublicFile($user->favicon_path);
            $faviconPath = $request->file('favicon')->store('favicons', 'public');
        }

        $user->fill([
            'accent_color' => $accent,
            'ui_theme' => $request->validated('ui_theme') ?: ($user->ui_theme ?: 'light'),
            'white_label_name' => $request->validated('white_label_name'),
            'white_label_logo_path' => $logoPath,
            'favicon_path' => $faviconPath,
            'server_name' => $request->validated('server_name'),
            'server_description' => $request->validated('server_description'),
        ]);

        $user->save();

        return Redirect::route('profile.edit', ['tab' => 'personalizacao'])->with('status', 'customization-updated');
    }

    public function updateIntegrations(ProfileIntegrationsUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $googleEnabled = array_key_exists('google_oauth_enabled', $data)
            ? (bool) $data['google_oauth_enabled']
            : (bool) $user->google_oauth_enabled;
        $allowPix = array_key_exists('allow_payment_pix', $data) ? (bool) $data['allow_payment_pix'] : (bool) $user->allow_payment_pix;
        $allowCartao = array_key_exists('allow_payment_cartao', $data) ? (bool) $data['allow_payment_cartao'] : (bool) $user->allow_payment_cartao;
        $allowBoleto = array_key_exists('allow_payment_boleto', $data) ? (bool) $data['allow_payment_boleto'] : (bool) $user->allow_payment_boleto;
        $allowTed = array_key_exists('allow_payment_ted', $data) ? (bool) $data['allow_payment_ted'] : (bool) $user->allow_payment_ted;
        $allowClienteEscolhe = array_key_exists('allow_payment_cliente_escolhe', $data) ? (bool) $data['allow_payment_cliente_escolhe'] : (bool) $user->allow_payment_cliente_escolhe;
        $allowBolepix = array_key_exists('allow_payment_bolepix', $data) ? (bool) $data['allow_payment_bolepix'] : (bool) $user->allow_payment_bolepix;

        $allowChargeUnica = array_key_exists('allow_charge_type_unica', $data) ? (bool) $data['allow_charge_type_unica'] : (bool) $user->allow_charge_type_unica;
        $allowChargeRecorrente = array_key_exists('allow_charge_type_recorrente', $data) ? (bool) $data['allow_charge_type_recorrente'] : (bool) $user->allow_charge_type_recorrente;
        $allowChargeParcelamento = array_key_exists('allow_charge_type_parcelamento', $data) ? (bool) $data['allow_charge_type_parcelamento'] : (bool) $user->allow_charge_type_parcelamento;
        $allowChargeCarne = array_key_exists('allow_charge_type_carne', $data) ? (bool) $data['allow_charge_type_carne'] : (bool) $user->allow_charge_type_carne;
        $allowChargeLinkPagamento = array_key_exists('allow_charge_type_link_pagamento', $data) ? (bool) $data['allow_charge_type_link_pagamento'] : (bool) $user->allow_charge_type_link_pagamento;
        $allowChargeCrediario = array_key_exists('allow_charge_type_crediario', $data) ? (bool) $data['allow_charge_type_crediario'] : (bool) $user->allow_charge_type_crediario;

        $notifyWa = array_key_exists('notify_charge_whatsapp', $data) ? (bool) $data['notify_charge_whatsapp'] : (bool) $user->notify_charge_whatsapp;
        $notifySms = array_key_exists('notify_charge_sms', $data) ? (bool) $data['notify_charge_sms'] : (bool) $user->notify_charge_sms;
        $notifyEmail = array_key_exists('notify_charge_email', $data) ? (bool) $data['notify_charge_email'] : (bool) $user->notify_charge_email;

        $patch = [
            'allow_payment_pix' => $allowPix,
            'allow_payment_cartao' => $allowCartao,
            'allow_payment_boleto' => $allowBoleto,
            'allow_payment_ted' => $allowTed,
            'allow_payment_cliente_escolhe' => $allowClienteEscolhe,
            'allow_payment_bolepix' => $allowBolepix,
            'allow_charge_type_unica' => $allowChargeUnica,
            'allow_charge_type_recorrente' => $allowChargeRecorrente,
            'allow_charge_type_parcelamento' => $allowChargeParcelamento,
            'allow_charge_type_carne' => $allowChargeCarne,
            'allow_charge_type_link_pagamento' => $allowChargeLinkPagamento,
            'allow_charge_type_crediario' => $allowChargeCrediario,
            'notify_charge_whatsapp' => $notifyWa,
            'notify_charge_sms' => $notifySms,
            'notify_charge_email' => $notifyEmail,
        ];

        if (array_key_exists('gemini_api_key', $data)) {
            $patch['gemini_api_key'] = $data['gemini_api_key'];
        }
        if (array_key_exists('smsmarket_api_key', $data)) {
            $patch['smsmarket_api_key'] = $data['smsmarket_api_key'];
        }
        if (array_key_exists('smsmarket_sender', $data)) {
            $patch['smsmarket_sender'] = $data['smsmarket_sender'];
        }
        if (array_key_exists('smtp_host', $data)) {
            $patch['smtp_host'] = $data['smtp_host'];
        }
        if (array_key_exists('smtp_port', $data)) {
            $patch['smtp_port'] = $data['smtp_port'];
        }
        if (array_key_exists('smtp_encryption', $data)) {
            $patch['smtp_encryption'] = ($data['smtp_encryption'] ?? null) === 'none' ? null : $data['smtp_encryption'];
        }
        if (array_key_exists('smtp_username', $data)) {
            $patch['smtp_username'] = $data['smtp_username'];
        }
        if (array_key_exists('smtp_password', $data)) {
            $patch['smtp_password'] = $data['smtp_password'];
        }
        if (array_key_exists('smtp_from_email', $data)) {
            $patch['smtp_from_email'] = $data['smtp_from_email'];
        }
        if (array_key_exists('smtp_from_name', $data)) {
            $patch['smtp_from_name'] = $data['smtp_from_name'];
        }

        $googleTouched = array_key_exists('google_oauth_enabled', $data)
            || array_key_exists('google_client_id', $data)
            || array_key_exists('google_client_secret', $data);
        if ($googleTouched) {
            $clientId = array_key_exists('google_client_id', $data) ? $data['google_client_id'] : $user->google_client_id;
            $clientSecret = array_key_exists('google_client_secret', $data) ? $data['google_client_secret'] : $user->google_client_secret;
            $patch['google_oauth_enabled'] = $googleEnabled;
            $patch['google_client_id'] = $clientId;
            $patch['google_client_secret'] = $clientSecret;
            $patch['integration_google_online'] = $googleEnabled && filled($clientId) && filled($clientSecret);
        }

        if (array_key_exists('whatsapp_session_name', $data)) {
            $sessionName = trim((string) $data['whatsapp_session_name']);
            $patch['whatsapp_session_name'] = $sessionName === '' ? 'user_'.$user->id : $sessionName;
        }

        if (array_key_exists('collection_sequence', $data)) {
            $patch['collection_sequence'] = $data['collection_sequence'];
        }
        foreach (['collection_message_1', 'collection_message_2', 'collection_message_3'] as $msgKey) {
            if (array_key_exists($msgKey, $data)) {
                $patch[$msgKey] = $data[$msgKey];
            }
        }
        $selectedSequence = (string) ($patch['collection_sequence'] ?? $user->collection_sequence ?? 'moderada');
        if (! in_array($selectedSequence, ['agressiva', 'moderada', 'amigavel'], true)) {
            $selectedSequence = 'moderada';
        }
        $defaultMessages = $this->defaultCollectionTemplatesBySequence($selectedSequence);
        $restoreDefaults = (bool) ($data['restore_collection_defaults'] ?? false);
        foreach ([1, 2, 3] as $idx) {
            $key = 'collection_message_'.$idx;
            $current = array_key_exists($key, $patch) ? (string) ($patch[$key] ?? '') : (string) ($user->{$key} ?? '');
            if ($restoreDefaults || trim($current) === '') {
                $patch[$key] = $defaultMessages[$idx - 1];
            }
        }

        $user->fill($patch);

        $clientBaseTouched = array_key_exists('clientbase_api_token', $data)
            || array_key_exists('integration_clientbase_enabled', $data);
        if ($clientBaseTouched) {
            $this->mergeClientBaseIntegrationIntoUser($user, $data);
            $explicit = $this->clientBaseBearerFromIntegrationsPayload($user, $data);
            $result = $this->clientBaseService->testClientBaseConnection($explicit);
            $user->integration_clientbase_online = $result['ok'];
            if ($result['ok']) {
                $user->forceFill([
                    'clientbase_merchant_balance_record' => $result['merchant_balance_record'],
                    'clientbase_merchant_balance_synced_at' => now(),
                ]);
            }
        }

        $user->save();

        // Tenta registar o utilizador como customer na ClientBase se:
        // 1. Tem integração ativa e token
        // 2. Ainda não tem UUID de customer
        if (filled($user->clientbase_api_token) && ! filled($user->clientbase_customer_uuid)) {
            try {
                $this->clientBaseService->registerSignupUser($user->fresh());
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('ProfileController: Falha ao registar utilizador como customer na ClientBase', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $tab = $data['return_tab'] ?? 'integracoes';
        $allowedReturn = ['integracoes', 'meios-cobranca', 'regua-cobrancas', 'canais-notificacao'];
        if (! in_array($tab, $allowedReturn, true)) {
            $tab = 'integracoes';
        }

        return Redirect::route('profile.edit', ['tab' => $tab])->with('status', 'integrations-updated');
    }

    public function whatsappQrCode(Request $request): RedirectResponse
    {
        $user = $request->user();
        $sessionName = trim((string) ($user->whatsapp_session_name ?? ''));
        if ($sessionName === '') {
            $sessionName = 'user_'.$user->id;
            $user->whatsapp_session_name = $sessionName;
            $user->save();
        }

        try {
            $this->wppconnectClient->startSession($sessionName);
            $qrPayload = $this->wppconnectClient->qrcode($sessionName);
            $statusPayload = $this->wppconnectClient->status($sessionName);

            $statusText = strtolower((string) (data_get($statusPayload, 'status') ?? data_get($statusPayload, 'message') ?? ''));
            if (str_contains($statusText, 'connected')) {
                $user->whatsapp_connected_at = now();
                $user->integration_whatsapp_online = true;
                $user->save();
            }

            $qr = (string) (data_get($qrPayload, 'qrcode') ?? data_get($qrPayload, 'qr') ?? data_get($qrPayload, 'base64') ?? '');
            if ($qr === '') {
                return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                    ->with('error', 'Não foi possível gerar o QR Code agora. Tente novamente em alguns segundos.');
            }

            if (! str_starts_with($qr, 'data:image')) {
                $qr = 'data:image/png;base64,'.$qr;
            }

            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('whatsapp_qr', $qr)
                ->with('status', 'whatsapp-qr-generated');
        } catch (\Throwable $e) {
            report($e);

            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('error', 'Falha ao contactar o provedor WhatsApp. Verifique a integração e tente novamente.');
        }
    }

    public function testIntegration(Request $request, string $channel): RedirectResponse
    {
        $user = $request->user();

        return match ($channel) {
            'gemini' => $this->testGemini($user),
            'smsmarket' => $this->testSmsmarket($user),
            'smtp' => $this->testSmtp($user),
            'whatsapp' => $this->testWhatsapp($user),
            'google' => $this->testGoogle($user),
            'clientbase' => $this->testClientBase($request, $user),
            default => Redirect::route('profile.edit', ['tab' => 'integracoes'])->with('error', 'Canal inválido para teste.'),
        };
    }

    public function testWhatsappMessage(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'whatsapp_test_phone' => ['required', 'string', 'max:30'],
        ]);

        $sessionName = trim((string) ($user->whatsapp_session_name ?? ''));
        if ($sessionName === '') {
            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('error', 'Configure a sessão WhatsApp antes de testar mensagens.');
        }

        $phone = preg_replace('/\D+/', '', (string) $validated['whatsapp_test_phone']) ?? '';
        if (strlen($phone) < 10) {
            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('error', 'Informe um número de WhatsApp válido com DDD.');
        }

        $message = 'Teste da integração WhatsApp Unnicapay em '.now()->format('d/m/Y H:i:s');

        try {
            $this->wppconnectClient->sendText($phone, $message, $sessionName);
            $user->integration_whatsapp_online = true;
            $user->whatsapp_connected_at = now();
            $user->save();

            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('status', 'test-whatsapp-message-ok');
        } catch (\Throwable) {
            $user->integration_whatsapp_online = false;
            $user->save();

            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('error', 'Falha ao enviar mensagem de teste no WhatsApp. Verifique a sessão e tente novamente.');
        }
    }

    public function testSmsMessage(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'sms_test_phone' => ['required', 'string', 'max:30'],
        ]);

        $phone = preg_replace('/\D+/', '', (string) $validated['sms_test_phone']) ?? '';
        if (strlen($phone) < 10) {
            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('error', 'Informe um número de telefone válido com DDD para teste de SMS.');
        }

        $message = 'Teste da integração SMS Unnicapay em '.now()->format('d/m/Y H:i:s');
        $ok = $this->smsMarketSmsSender->send($user, $phone, $message);

        $user->integration_sms_online = $ok;
        $user->save();

        return Redirect::route('profile.edit', ['tab' => 'integracoes'])
            ->with($ok ? 'status' : 'error', $ok ? 'test-sms-real-ok' : 'Falha ao enviar SMS de teste. Verifique as credenciais e tente novamente.');
    }

    public function testSmtpMessage(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'smtp_test_email' => ['required', 'email'],
        ]);

        $ok = filled($user->smtp_host) && filled($user->smtp_port) && filled($user->smtp_username)
            && filled($user->smtp_password) && filled($user->smtp_from_email);

        if (! $ok) {
            $user->integration_smtp_online = false;
            $user->save();

            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('error', 'Preencha as configurações SMTP antes do teste real.');
        }

        try {
            config([
                'mail.mailers.smtp_test' => [
                    'transport' => 'smtp',
                    'host' => $user->smtp_host,
                    'port' => (int) $user->smtp_port,
                    'encryption' => $user->smtp_encryption,
                    'username' => $user->smtp_username,
                    'password' => $user->smtp_password,
                    'timeout' => 15,
                ],
                'mail.from.address' => $user->smtp_from_email,
                'mail.from.name' => $user->smtp_from_name ?: $user->name,
            ]);

            Mail::mailer('smtp_test')->raw(
                'Teste real da integração SMTP Unnicapay em '.now()->format('d/m/Y H:i:s'),
                function ($m) use ($validated): void {
                    $m->to($validated['smtp_test_email'])->subject('Teste real SMTP Unnicapay');
                }
            );
            $ok = true;
        } catch (\Throwable) {
            $ok = false;
        }

        $user->integration_smtp_online = $ok;
        $user->save();

        return Redirect::route('profile.edit', ['tab' => 'integracoes'])
            ->with($ok ? 'status' : 'error', $ok ? 'test-smtp-real-ok' : 'Falha ao enviar e-mail de teste SMTP.');
    }

    private function testGemini(\App\Models\User $user): RedirectResponse
    {
        $ok = filled($user->gemini_api_key);
        $user->integration_gemini_online = $ok;
        $user->save();

        return Redirect::route('profile.edit', ['tab' => 'integracoes'])
            ->with($ok ? 'status' : 'error', $ok ? 'test-gemini-ok' : 'Configure a GEMINI_API_KEY para testar.');
    }

    private function testSmsmarket(\App\Models\User $user): RedirectResponse
    {
        if (! filled($user->smsmarket_api_key)) {
            $user->integration_sms_online = false;
            $user->save();

            return Redirect::route('profile.edit', ['tab' => 'integracoes'])->with('error', 'Configure a chave da SMSMarket para testar.');
        }

        try {
            $response = Http::timeout(12)
                ->withToken((string) $user->smsmarket_api_key)
                ->acceptJson()
                ->get(rtrim((string) config('services.smsmarket.base_url'), '/').'/');
            $ok = $response->status() < 500;
        } catch (\Throwable) {
            $ok = false;
        }

        $user->integration_sms_online = $ok;
        $user->save();

        return Redirect::route('profile.edit', ['tab' => 'integracoes'])
            ->with($ok ? 'status' : 'error', $ok ? 'test-sms-ok' : 'Falha no teste SMSMarket.');
    }

    private function testSmtp(\App\Models\User $user): RedirectResponse
    {
        $ok = filled($user->smtp_host) && filled($user->smtp_port) && filled($user->smtp_username)
            && filled($user->smtp_password) && filled($user->smtp_from_email);

        if ($ok) {
            try {
                config([
                    'mail.mailers.smtp_test' => [
                        'transport' => 'smtp',
                        'host' => $user->smtp_host,
                        'port' => (int) $user->smtp_port,
                        'encryption' => $user->smtp_encryption,
                        'username' => $user->smtp_username,
                        'password' => $user->smtp_password,
                        'timeout' => 15,
                    ],
                    'mail.from.address' => $user->smtp_from_email,
                    'mail.from.name' => $user->smtp_from_name ?: $user->name,
                ]);

                Mail::mailer('smtp_test')->raw('Teste de conexão SMTP Unnicapay.', function ($m) use ($user): void {
                    $m->to($user->email)->subject('Teste SMTP');
                });
            } catch (\Throwable) {
                $ok = false;
            }
        }

        $user->integration_smtp_online = $ok;
        $user->save();

        return Redirect::route('profile.edit', ['tab' => 'integracoes'])
            ->with($ok ? 'status' : 'error', $ok ? 'test-smtp-ok' : 'Falha no teste SMTP.');
    }

    private function testWhatsapp(\App\Models\User $user): RedirectResponse
    {
        $sessionName = trim((string) ($user->whatsapp_session_name ?? ''));
        if ($sessionName === '') {
            $user->integration_whatsapp_online = false;
            $user->save();

            return Redirect::route('profile.edit', ['tab' => 'integracoes'])->with('error', 'Configure a sessão WhatsApp primeiro.');
        }

        try {
            $statusPayload = $this->wppconnectClient->status($sessionName);
            $statusText = strtolower((string) (data_get($statusPayload, 'status') ?? data_get($statusPayload, 'message') ?? ''));
            $ok = str_contains($statusText, 'connected');
            if ($ok) {
                $user->whatsapp_connected_at = now();
            }
        } catch (\Throwable) {
            $ok = false;
        }

        $user->integration_whatsapp_online = $ok;
        $user->save();

        return Redirect::route('profile.edit', ['tab' => 'integracoes'])
            ->with($ok ? 'status' : 'error', $ok ? 'test-whatsapp-ok' : 'WhatsApp offline. Escaneie o QR Code.');
    }

    private function testGoogle(\App\Models\User $user): RedirectResponse
    {
        $ok = (bool) $user->google_oauth_enabled && filled($user->google_client_id) && filled($user->google_client_secret);
        $user->integration_google_online = $ok;
        $user->save();

        return Redirect::route('profile.edit', ['tab' => 'integracoes'])
            ->with($ok ? 'status' : 'error', $ok ? 'test-google-ok' : 'Configure e ative o Google OAuth para testar.');
    }

    private function testClientBase(Request $request, \App\Models\User $user): RedirectResponse
    {
        $validated = $request->validate([
            'clientbase_api_token' => ['nullable', 'string', 'max:60000'],
            'integration_clientbase_enabled' => ['sometimes', 'boolean'],
        ]);

        $this->mergeClientBaseIntegrationIntoUser($user, $validated);

        $explicit = $this->clientBaseBearerFromIntegrationsPayload($user, $validated);

        if ($explicit === null && trim((string) ($user->clientbase_api_token ?? '')) === '') {
            $user->integration_clientbase_online = false;
            $user->save();

            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('error', 'Cole seu token JWT ClientBase no campo de token. Depois clique em «Salvar» ou «Testar conexão».');
        }

        $result = $this->clientBaseService->testClientBaseConnection($explicit);
        $user->integration_clientbase_online = $result['ok'];
        if ($result['ok']) {
            $user->forceFill([
                'clientbase_merchant_balance_record' => $result['merchant_balance_record'],
                'clientbase_merchant_balance_synced_at' => now(),
            ]);
        }
        $user->save();

        return Redirect::route('profile.edit', ['tab' => 'integracoes'])
            ->with(
                $result['ok'] ? 'status' : 'error',
                $result['ok'] ? 'test-clientbase-ok' : $this->clientBaseConnectionErrorFlash($result['detail'])
            );
    }

    public function refreshClientbaseCustomer(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isComerciante() || ! filled($user->clientbase_customer_uuid)) {
            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('error', 'Apenas comerciantes com contacto ClientBase podem atualizar este espelho.');
        }

        $ok = $this->clientBaseService->refreshCustomerRecordSnapshot($user->fresh());

        return Redirect::route('profile.edit', ['tab' => 'integracoes'])
            ->with($ok ? 'status' : 'error', $ok ? 'clientbase-customer-synced' : 'Não foi possível obter o contacto na ClientBase. Verifique o seu token e o path em CLIENTBASE_CUSTOMERS_SHOW_PATH_TEMPLATE.');
    }

    /**
     * Tenta registar o utilizador como customer na ClientBase se ainda não está registado.
     * Útil quando a integração foi adicionada após a criação da conta.
     */
    public function registerClientbaseCustomer(Request $request): RedirectResponse
    {
        $user = $request->user();
        
        if (! filled($user->clientbase_api_token)) {
            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('error', 'Configure o seu token ClientBase nas Integrações antes de registar como contacto.');
        }

        if (filled($user->clientbase_customer_uuid)) {
            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('status', 'clientbase-customer-already-registered');
        }

        try {
            $this->clientBaseService->registerSignupUser($user->fresh());
            $user->refresh();
            
            if (filled($user->clientbase_customer_uuid)) {
                return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                    ->with('status', 'clientbase-customer-registered');
            }

            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('error', 'Não foi possível obter o contacto na ClientBase. Verifique o seu papel (deve ser comerciante) e o token.');
        } catch (\Throwable $e) {
            return Redirect::route('profile.edit', ['tab' => 'integracoes'])
                ->with('error', 'Falha ao registar na ClientBase: '.Str::limit($e->getMessage(), 240));
        }
    }

    /**
     * Token JWT enviado no pedido (ainda não gravado) ou já fundido em {@see User} após merge.
     *
     * @param  array<string, mixed>  $data
     */
    private function clientBaseBearerFromIntegrationsPayload(\App\Models\User $user, array $data): ?string
    {
        if (array_key_exists('clientbase_api_token', $data) && filled($data['clientbase_api_token'])) {
            return trim((string) $data['clientbase_api_token']);
        }

        if (filled($user->clientbase_api_token)) {
            return trim((string) $user->clientbase_api_token);
        }

        return null;
    }

    private function clientBaseConnectionErrorFlash(?string $detail): string
    {
        $base = 'Falha ao contactar a API de pagamentos. Verifique o seu token e a rede.';

        if ($detail !== null && trim($detail) !== '') {
            return $base.' '.Str::limit(trim($detail), 240);
        }

        return $base;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function mergeClientBaseIntegrationIntoUser(\App\Models\User $user, array $data): void
    {
        if (array_key_exists('clientbase_api_token', $data) && filled($data['clientbase_api_token'])) {
            $user->clientbase_api_token = $data['clientbase_api_token'];
        }
        if (array_key_exists('integration_clientbase_enabled', $data)) {
            $user->integration_clientbase_enabled = (bool) $data['integration_clientbase_enabled'];
        }
    }

    public function toggleTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $request->user()->update([
            'two_factor_enabled' => $request->boolean('enabled'),
        ]);

        return Redirect::route('profile.edit', ['tab' => 'seguranca'])->with('status', '2fa-updated');
    }

    public function submitDocumentation(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isComerciante()) {
            return Redirect::route('profile.edit', ['tab' => 'dados'])
                ->with('error', 'Apenas contas de comerciante enviam documentação para validação da conta.');
        }

        $company = $user->company()->firstOrCreate(
            ['user_id' => $user->id],
            ['name' => '']
        );

        $errors = [];

        if (trim((string) $user->name) === '') {
            $errors['name'] = 'Preencha o nome completo na aba Dados pessoais.';
        }
        if (trim((string) ($user->phone ?? '')) === '') {
            $errors['phone'] = 'Preencha o telefone na aba Dados pessoais.';
        }
        if (trim((string) ($user->document ?? '')) === '') {
            $errors['document'] = 'Indique o CPF ou documento de identificação na aba Dados pessoais.';
        }

        if (trim((string) $company->name) === '') {
            $errors['company_name'] = 'Indique o nome da empresa.';
        }
        if (trim((string) ($company->cnpj ?? '')) === '') {
            $errors['company_cnpj'] = 'Indique o CNPJ da empresa.';
        }
        if (trim((string) ($company->address ?? '')) === '') {
            $errors['company_address'] = 'Indique o endereço completo da empresa.';
        }
        if (trim((string) ($company->city ?? '')) === '') {
            $errors['company_city'] = 'Indique a cidade.';
        }
        if (trim((string) ($company->state ?? '')) === '') {
            $errors['company_state'] = 'Indique o estado (UF).';
        }

        if ($company->contrato_social_path === null || $company->contrato_social_path === '') {
            $errors['company_contrato_social'] = 'Carregue o contrato social (ou documento equivalente) na aba Dados da empresa.';
        }

        if ($errors !== []) {
            return Redirect::route('profile.edit', ['tab' => 'empresa'])
                ->withErrors($errors)
                ->with('error', 'Complete todos os campos obrigatórios e anexe a documentação antes de enviar.');
        }

        $user->documentation_submitted_at = now();
        $user->save();

        return Redirect::route('dashboard')->with('status', 'documentation-submitted');
    }

    public function storeBankAccount(StoreProfileBankAccountRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        try {
            $json = $this->clientBaseService->createBankAccountForUser($user, $validated);
        } catch (\Throwable $e) {
            return Redirect::route('profile.edit', ['tab' => 'contas-bancarias'])
                ->with('error', 'Conta bancária (serviço remoto): '.$e->getMessage());
        }

        $remoteUuid = Arr::get($json, 'record.uuid');
        if (! is_string($remoteUuid) || $remoteUuid === '') {
            $remoteUuid = Arr::get($json, 'uuid');
        }
        $remoteUuid = is_string($remoteUuid) && $remoteUuid !== '' ? $remoteUuid : null;

        $docDigits = isset($validated['holder_document']) ? preg_replace('/\D+/', '', (string) $validated['holder_document']) : '';

        $pix = isset($validated['pix_key']) ? trim((string) $validated['pix_key']) : '';
        $pix = $pix !== '' ? $pix : null;

        BankAccount::query()->create([
            'user_id' => $user->id,
            'clientbase_uuid' => $remoteUuid,
            'bank_code' => $validated['bank_code'],
            'agency' => $validated['agency'],
            'account' => $validated['account'],
            'account_digit' => $validated['account_digit'] ?? null,
            'account_type' => $validated['account_type'],
            'holder_name' => isset($validated['holder_name']) && trim((string) $validated['holder_name']) !== '' ? trim((string) $validated['holder_name']) : null,
            'holder_document' => $docDigits !== '' ? $docDigits : null,
            'pix_key' => $pix,
        ]);

        return Redirect::route('profile.edit', ['tab' => 'contas-bancarias'])
            ->with('status', 'bank-account-created');
    }

    public function destroyBankAccount(Request $request, BankAccount $bankAccount): RedirectResponse
    {
        abort_unless($bankAccount->user_id === $request->user()->id, 403);

        if (filled($bankAccount->clientbase_uuid)) {
            try {
                $this->clientBaseService->deleteBankAccountForUser($request->user(), (string) $bankAccount->clientbase_uuid);
            } catch (\Throwable $e) {
                return Redirect::route('profile.edit', ['tab' => 'contas-bancarias'])
                    ->with('error', 'Remover conta (serviço remoto): '.$e->getMessage());
            }
        }

        $bankAccount->delete();

        return Redirect::route('profile.edit', ['tab' => 'contas-bancarias'])
            ->with('status', 'bank-account-deleted');
    }

    public function revokeSessions(Request $request): RedirectResponse
    {
        if (config('session.driver') !== 'database') {
            return Redirect::route('profile.edit', ['tab' => 'seguranca'])
                ->with('error', 'Sessões em banco não estão ativas (SESSION_DRIVER).');
        }

        $userId = $request->user()->id;
        $currentId = $request->session()->getId();

        DB::table('sessions')
            ->where('user_id', $userId)
            ->where('id', '!=', $currentId)
            ->delete();

        return Redirect::route('profile.edit', ['tab' => 'seguranca'])->with('status', 'sessions-revoked');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        $this->deletePublicFile($user->profile_photo_path);
        $this->deletePublicFile($user->white_label_logo_path);
        $this->deletePublicFile($user->favicon_path);

        if ($user->company) {
            $this->deletePublicFile($user->company->logo_path);
            $this->deletePublicFile($user->company->contrato_social_path);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    private function deletePublicFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    public function updateFinancialPolicy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $defaults = $this->defaultFinancialPolicy();

        $validated = $request->validate([
            'enable_negativacao_serasa' => ['sometimes', 'boolean'],
            'enable_juros_mora' => ['sometimes', 'boolean'],
            'enable_multa_atraso' => ['sometimes', 'boolean'],
            'enable_desconto_pagamento_dia' => ['sometimes', 'boolean'],
            'dias_negativacao_serasa' => ['sometimes', 'integer', 'min:1', 'max:180'],
            'juros_mora_percentual' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'multa_atraso_percentual' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'desconto_pagamento_dia_percentual' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ]);

        $user->enable_negativacao_serasa = $validated['enable_negativacao_serasa'] ?? $user->enable_negativacao_serasa ?? $defaults['enable_negativacao_serasa'];
        $user->enable_juros_mora = $validated['enable_juros_mora'] ?? $user->enable_juros_mora ?? $defaults['enable_juros_mora'];
        $user->enable_multa_atraso = $validated['enable_multa_atraso'] ?? $user->enable_multa_atraso ?? $defaults['enable_multa_atraso'];
        $user->enable_desconto_pagamento_dia = $validated['enable_desconto_pagamento_dia'] ?? $user->enable_desconto_pagamento_dia ?? $defaults['enable_desconto_pagamento_dia'];
        $user->dias_negativacao_serasa = $validated['dias_negativacao_serasa'] ?? $user->dias_negativacao_serasa ?? $defaults['dias_negativacao_serasa'];
        $user->juros_mora_percentual = $validated['juros_mora_percentual'] ?? $user->juros_mora_percentual ?? $defaults['juros_mora_percentual'];
        $user->multa_atraso_percentual = $validated['multa_atraso_percentual'] ?? $user->multa_atraso_percentual ?? $defaults['multa_atraso_percentual'];
        $user->desconto_pagamento_dia_percentual = $validated['desconto_pagamento_dia_percentual'] ?? $user->desconto_pagamento_dia_percentual ?? $defaults['desconto_pagamento_dia_percentual'];

        $user->save();
        $this->applyFinancialPolicyToUserCharges($user);

        return Redirect::route('profile.edit', ['tab' => 'politica-financeira'])
            ->with('status', 'politica-financeira-updated');
    }

    public function updateInvoiceCustomization(Request $request): RedirectResponse
    {
        $user = $request->user();
        $defaults = $this->defaultInvoiceCustomization();

        $validated = $request->validate([
            'invoice_accent_color' => ['sometimes', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'invoice_footer_message' => ['sometimes', 'nullable', 'string', 'max:500'],
            'invoice_show_payer_details' => ['sometimes', 'boolean'],
            'invoice_show_dates' => ['sometimes', 'boolean'],
            'invoice_show_payment_methods' => ['sometimes', 'boolean'],
        ]);

        $user->invoice_accent_color = $validated['invoice_accent_color'] ?? $user->invoice_accent_color ?? $defaults['invoice_accent_color'];
        $footer = $validated['invoice_footer_message'] ?? $user->invoice_footer_message;
        $user->invoice_footer_message = is_string($footer) && trim($footer) !== ''
            ? $footer
            : $defaults['invoice_footer_message'];
        $user->invoice_show_payer_details = $validated['invoice_show_payer_details'] ?? $user->invoice_show_payer_details ?? true;
        $user->invoice_show_dates = $validated['invoice_show_dates'] ?? $user->invoice_show_dates ?? true;
        $user->invoice_show_payment_methods = $validated['invoice_show_payment_methods'] ?? $user->invoice_show_payment_methods ?? true;

        $user->save();

        return Redirect::route('profile.edit', ['tab' => 'personalizacao-fatura'])
            ->with('status', 'invoice-customization-updated');
    }

    /**
     * @return array{invoice_accent_color:string,invoice_footer_message:string}
     */
    private function defaultInvoiceCustomization(): array
    {
        return [
            'invoice_accent_color' => '#1D4ED8',
            'invoice_footer_message' => 'UnnicaPay - plataforma oficial de cobrancas digitais da sua empresa. Em caso de duvidas sobre esta fatura, contacte o suporte comercial pelo canal oficial.',
        ];
    }

    /**
     * @return array{enable_negativacao_serasa:bool,enable_juros_mora:bool,enable_multa_atraso:bool,enable_desconto_pagamento_dia:bool,dias_negativacao_serasa:int,juros_mora_percentual:float,multa_atraso_percentual:float,desconto_pagamento_dia_percentual:float}
     */
    private function defaultFinancialPolicy(): array
    {
        return [
            'enable_negativacao_serasa' => false,
            'enable_juros_mora' => true,
            'enable_multa_atraso' => true,
            'enable_desconto_pagamento_dia' => false,
            'dias_negativacao_serasa' => 30,
            'juros_mora_percentual' => 2.00,
            'multa_atraso_percentual' => 2.00,
            'desconto_pagamento_dia_percentual' => 0.00,
        ];
    }

    private function applyFinancialPolicyToUserCharges(\App\Models\User $user): void
    {
        Charge::query()
            ->where('user_id', $user->id)
            ->update([
                'serasa_negativation_enabled' => (bool) ($user->enable_negativacao_serasa ?? false),
                'serasa_negativation_after_days' => (int) ($user->dias_negativacao_serasa ?? 30),
                'interest_percent_month' => (bool) ($user->enable_juros_mora ?? true)
                    ? (float) ($user->juros_mora_percentual ?? 0)
                    : 0.0,
                'fine_percent' => (bool) ($user->enable_multa_atraso ?? true)
                    ? (float) ($user->multa_atraso_percentual ?? 0)
                    : 0.0,
                'on_time_discount_percent' => (bool) ($user->enable_desconto_pagamento_dia ?? false)
                    ? (float) ($user->desconto_pagamento_dia_percentual ?? 0)
                    : 0.0,
            ]);
    }

    /**
     * @return array{0:string,1:string,2:string}
     */
    private function defaultCollectionTemplatesBySequence(string $sequence): array
    {
        return match ($sequence) {
            'agressiva' => [
                'Olá {cliente}. A {empresa} identificou a fatura de R$ {valor} vencida em {vencimento}. Regularize hoje para evitar evolução de cobrança. Acesse: {link_fatura}. CNPJ: {empresa_cnpj}.',
                '{cliente}, reforçamos em caráter prioritário: fatura de R$ {valor} em atraso desde {vencimento}. Quite agora em {link_fatura}. Atendimento {empresa}: {empresa_endereco}.',
                'Último aviso da {empresa} antes de medidas administrativas: fatura de R$ {valor} pendente desde {vencimento}. Regularização imediata em {link_fatura}. {empresa_cidade_uf}.',
            ],
            'amigavel' => [
                'Olá {cliente}, tudo bem? A {empresa} identificou a fatura de R$ {valor} com vencimento em {vencimento}. Para facilitar, segue o link: {link_fatura}.',
                '{cliente}, lembrete amigável da {empresa}: sua fatura de R$ {valor} ainda está pendente. Se precisar de apoio, conte conosco. Pagamento: {link_fatura}.',
                '{cliente}, para manter seu cadastro em dia com a {empresa}, pedimos a regularização da fatura de R$ {valor}. Link direto: {link_fatura}.',
            ],
            default => [
                'Olá {cliente}, a {empresa} informa que a fatura de R$ {valor} venceu em {vencimento}. Regularize em: {link_fatura}.',
                '{cliente}, lembrete da {empresa}: a fatura de R$ {valor} permanece pendente. Evite encargos pagando por aqui: {link_fatura}.',
                'Último lembrete da {empresa}: fatura de R$ {valor} em atraso desde {vencimento}. Regularize agora em {link_fatura}.',
            ],
        };
    }
}
