<?php

namespace App\Services\ClientBase;

use App\Models\Charge;
use App\Models\Client;
use App\Models\ClientbaseAccount;
use App\Models\Role;
use App\Models\ContaPagar;
use App\Models\Plano;
use App\Models\Produto;
use App\Models\Servico;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Payloads alinhados à documentação ClientBase: POST /v3/customers, POST product_links e Recurrences.
 *
 * @see https://api.clientbase.com.br/doc
 * @see https://api.clientbase.com.br/doc#tag/Product-Links
 * @see https://api.clientbase.com.br/doc#tag/Products
 * @see https://api.clientbase.com.br/doc#tag/Recurrences
 * @see https://api.clientbase.com.br/doc#tag/Billings
 */
final class ClientBaseService
{
    /**
     * Criação de cobranças na ClientBase.
     *
     * Usa somente endpoint de faturamento/billings (sem Product Links e sem direct_pay).
     * Endpoint configurável: POST CLIENTBASE_BILLINGS_CREATE_PATH (ex.: /v3/billings).
     */
    public function syncChargeToClientBaseBillings(User $merchant, Charge $charge): void
    {
        if (! $merchant->canSyncChargesToClientBase()) {
            return;
        }

        $charge->loadMissing('client');
        if (! $this->billingCreateV3Enabled()) {
            throw new \RuntimeException(
                'Criação de cobrança exige endpoint de fatura (billings). Configure CLIENTBASE_BILLINGS_CREATE_PATH.'
            );
        }

        $this->pushBillingCreateV3($merchant, $charge);
    }

    public function pushCharge(User $merchant, Charge $charge): void
    {
        if (! $merchant->canSyncChargesToClientBase()) {
            return;
        }

        $productUuid = $merchant->resolvedClientBaseProductUuid();

        $charge->loadMissing('client');
        $client = $charge->client;
        if ($client === null) {
            throw new \RuntimeException('Cliente não encontrado para sincronizar com a integração.');
        }

        $paymentTypes = $this->paymentTypeStringForMerchant($merchant);
        if ($paymentTypes === '') {
            throw new \RuntimeException('Ative pelo menos um meio PIX, Boleto ou Cartão no perfil para gerar o link de pagamento na integração.');
        }

        $groupUuid = $merchant->resolvedClientBaseCustomerGroupUuid();

        $customerUuid = $this->ensureCustomerUuid($merchant, $client, $groupUuid);

        $payload = $this->buildProductLinkPayload(
            $merchant,
            $charge,
            $client,
            $customerUuid,
            $paymentTypes,
            $productUuid,
            $groupUuid
        );

        $extra = config('services.clientbase.product_links_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        $rawPath = trim((string) config('services.clientbase.product_links_path', '/v3/product_links'));
        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;

        $response = $this->requestWithUser($merchant, 'post', $path, $payload);
        $this->assertApiSuccess($response);

        $json = $response->json();
        $json = is_array($json) ? $json : [];
        $extracted = $this->extractProductLinkFromApiResponse($json);
        $linkUuid = $extracted['uuid'];
        $linkUrl = $extracted['link'];

        if ($linkUuid === '' || $linkUrl === '') {
            throw new \RuntimeException('Resposta inválida da API (links de checkout: record.uuid e link/url).');
        }

        $charge->forceFill([
            'clientbase_product_link_uuid' => $linkUuid,
            'clientbase_checkout_url' => $linkUrl,
        ])->save();
    }

    /**
     * GET Merchant balance (JWT da conta autenticada na ClientBase — MASTER na plataforma SaaS).
     *
     * @return array{
     *     connection_ok: bool,
     *     http_status: int,
     *     body: array,
     *     record: ?array,
     *     error: mixed,
     *     message: ?string,
     *     path: string
     * }
     *
     * @see https://api.clientbase.com.br/doc#tag/Merchant/paths/~1v1~1merchants~1balance/get
     */
    public function fetchMerchantBalance(?string $explicitBearerToken = null): array
    {
        $token = is_string($explicitBearerToken) && trim($explicitBearerToken) !== '' ? trim($explicitBearerToken) : null;

        if ($token === null || $token === '') {
            return [
                'connection_ok' => false,
                'http_status' => 0,
                'body' => [],
                'record' => null,
                'error' => true,
                'message' => 'Sem token JWT.',
                'path' => '',
            ];
        }

        $path = trim((string) config('services.clientbase.master_connection_path', '/v1/merchants/balance'));
        if ($path === '' || ! str_starts_with($path, '/')) {
            $path = '/v1/merchants/balance';
        }

        $query = config('services.clientbase.merchants_balance_query_extra');
        $query = is_array($query) ? $query : [];
        $pathWithQuery = $this->appendQueryToPath($path, $query);

        try {
            $response = $this->requestWithBearer($token, 'get', $pathWithQuery);
            $parsed = $this->interpretClientBaseJsonResponse($response);

            return array_merge($parsed, [
                'connection_ok' => $response->successful() && ($parsed['error'] !== true),
                'path' => $pathWithQuery,
            ]);
        } catch (\Throwable $e) {
            Log::warning('ClientBase fetchMerchantBalance: exceção ao contactar API.', [
                'message' => $e->getMessage(),
                'path' => $pathWithQuery,
            ]);

            return [
                'connection_ok' => false,
                'http_status' => 0,
                'body' => [],
                'record' => null,
                'error' => true,
                'message' => Str::limit($e->getMessage(), 220),
                'path' => $pathWithQuery,
            ];
        }
    }

    /**
     * @return array{
     *     ok: bool,
     *     detail: ?string,
     *     merchant_balance_record: ?array,
     *     merchant_balance_body: array,
     *     http_status?: int
     * }
     */
    public function testClientBaseConnection(?string $explicitBearerToken = null): array
    {
        $token = is_string($explicitBearerToken) && trim($explicitBearerToken) !== ''
            ? trim($explicitBearerToken)
            : null;

        if ($token === null || $token === '') {
            return [
                'ok' => false,
                'detail' => 'Cole seu token JWT ClientBase nas Integrações do seu perfil.',
                'merchant_balance_record' => null,
                'merchant_balance_body' => [],
            ];
        }

        try {
            $r = $this->fetchMerchantBalance($explicitBearerToken);

            if ($r['connection_ok']) {
                return [
                    'ok' => true,
                    'detail' => null,
                    'merchant_balance_record' => $r['record'],
                    'merchant_balance_body' => $r['body'],
                    'http_status' => $r['http_status'],
                ];
            }

            $detail = 'HTTP '.(string) $r['http_status'];
            if (is_string($r['message']) && $r['message'] !== '') {
                $detail .= ': '.$r['message'];
            } elseif (is_array($r['body']['errors'] ?? null)) {
                $detail .= ': '.json_encode($r['body']['errors'], JSON_UNESCAPED_UNICODE);
            } else {
                $body = strip_tags(json_encode($r['body'], JSON_UNESCAPED_UNICODE) ?: '');
                if ($body !== '') {
                    $detail .= ' — '.Str::limit($body, 220);
                }
            }

            return [
                'ok' => false,
                'detail' => $detail,
                'merchant_balance_record' => $r['record'],
                'merchant_balance_body' => $r['body'],
                'http_status' => $r['http_status'],
            ];
        } catch (\Throwable $e) {
            Log::warning('ClientBase testMasterConnection: exceção ao contactar API.', [
                'message' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'detail' => Str::limit($e->getMessage(), 220),
                'merchant_balance_record' => null,
                'merchant_balance_body' => [],
            ];
        }
    }

    /**
     * Atualiza o espelho JSON do contacto (customer) do comerciante via GET na ClientBase.
     *
     * @see https://api.clientbase.com.br/doc#tag/Customers
     */
    public function refreshCustomerRecordSnapshot(User $user): bool
    {
        if (! $user->isComerciante()) {
            return false;
        }

        if (trim((string) ($user->clientbase_api_token ?? '')) === '') {
            return false;
        }

        $uuid = trim((string) ($user->clientbase_customer_uuid ?? ''));
        if ($uuid === '') {
            return false;
        }

        $tpl = trim((string) config('services.clientbase.customers_show_path_template', ''));
        if ($tpl === '') {
            return false;
        }

        $path = str_replace('{customer_uuid}', rawurlencode($uuid), $tpl);
        $path = str_starts_with($path, '/') ? $path : '/'.$path;

        try {
            $response = $this->requestWithUser($user, 'get', $path);
            $this->assertApiSuccess($response);
            $json = $response->json();
            $json = is_array($json) ? $json : [];
            $record = is_array($json['record'] ?? null) ? $json['record'] : $json;

            ClientbaseAccount::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'customer_uuid' => $uuid,
                    'customer_record_json' => $record,
                    'customer_record_synced_at' => now(),
                    'status' => is_string($record['status'] ?? null) ? Str::limit((string) $record['status'], 32, '') : 'active',
                ]
            );

            return true;
        } catch (\Throwable $e) {
            Log::warning('ClientBase: falha ao atualizar snapshot do customer.', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @return array{http_status: int, body: array, record: ?array, error: mixed, message: ?string}
     */
    private function interpretClientBaseJsonResponse(Response $response): array
    {
        $body = $response->json();
        $body = is_array($body) ? $body : [];
        $record = is_array($body['record'] ?? null) ? $body['record'] : null;
        if ($record === null && ($body['error'] ?? null) !== true && $body !== []) {
            $record = $body;
        }
        $msg = $body['message'] ?? null;

        return [
            'http_status' => $response->status(),
            'body' => $body,
            'record' => $record,
            'error' => $body['error'] ?? null,
            'message' => is_string($msg) ? $msg : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function appendQueryToPath(string $path, array $query): string
    {
        $path = str_starts_with($path, '/') ? $path : '/'.$path;
        if ($query === []) {
            return $path;
        }

        return $path.(str_contains($path, '?') ? '&' : '?').http_build_query($query);
    }

    /**
     * Registros automáticos na ClientBase durante signup estão desabilitados (cada usuário gerencia seu próprio account).
     * Os usuários podem configurar seu token ClientBase nas Integrações do perfil após o signup.
     */
    public static function registrationSyncReady(): bool
    {
        return (bool) config('services.clientbase.auto_register_signups', false);
    }

    /**
     * Regista o comerciante na ClientBase como contacto (POST /v3/customers) usando seu próprio token.
     *
     * Na API ClientBase o recurso chama-se «customer» (contacto/subconta para cobranças). Apenas contas de painel
     * {@see Role::COMERCIANTE} sem gestor (registo público / Google) — logins de portal {@see Role::CLIENTE} /
     * {@see Role::CLIENTE_FINAL} não são criados por este fluxo.
     *
     * Não bloqueia o registo local se a API falhar (erros são apenas reportados pelo chamador).
     */
    public function registerSignupUser(User $user): void
    {
        if (! (bool) config('services.clientbase.merchant_customer_post_on_signup', true)) {
            return;
        }

        $token = $this->getUserApiToken($user);
        if ($token === null) {
            Log::warning('ClientBase: Token não configurado para este usuário — o comerciante não será criado como customer. Defina o token nas Integrações do seu perfil.');

            return;
        }

        if (filled($user->clientbase_customer_uuid)) {
            return;
        }

        if ($user->managed_by_user_id !== null) {
            return;
        }

        if (! $user->hasRole(Role::COMERCIANTE)) {
            return;
        }

        $phone = $this->normalizeBrazilPhone($user->phone)
            ?? $this->normalizeBrazilPhone((string) config('services.clientbase.registration_default_phone'));
        if ($phone === null) {
            $phone = '+5511999999999';
        }

        $groupUuid = config('services.clientbase.registration_customer_group_uuid');
        $groupUuid = is_string($groupUuid) && trim($groupUuid) !== '' ? trim($groupUuid) : null;
        if ($groupUuid === null || $groupUuid === '') {
            $groupUuid = $user->resolvedClientBaseCustomerGroupUuid();
        }

        if ($groupUuid === null || $groupUuid === '') {
            Log::warning('ClientBase: customer_groups_uuid em falta — defina CLIENTBASE_REGISTRATION_CUSTOMER_GROUP_UUID ou CLIENTBASE_DEFAULT_CUSTOMER_GROUP_UUID (ou no perfil do superadmin) para o comerciante aparecer na ClientBase.');
        }

        $payload = $this->buildCreateCustomerPayloadFromUser($user, $phone, $groupUuid);

        $rawPath = trim((string) config('services.clientbase.customers_path', '/v3/customers'));
        if ($rawPath === '') {
            Log::warning('ClientBase: CLIENTBASE_CUSTOMERS_PATH vazio — não é enviado POST do comerciante.');

            return;
        }

        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;

        $response = $this->requestWithUser($user, 'post', $path, $payload);
        $this->assertApiSuccess($response);

        $record = $response->json('record');
        $uuid = is_array($record) && isset($record['uuid']) ? (string) $record['uuid'] : '';

        if ($uuid === '') {
            return;
        }

        $user->forceFill(['clientbase_customer_uuid' => $uuid])->save();

        $record = is_array($record) ? $record : [];
        $status = 'active';
        if ($record !== [] && array_key_exists('status', $record)) {
            $st = $record['status'];
            $status = is_scalar($st) ? Str::limit(trim((string) $st), 32, '') : 'active';
            if ($status === '') {
                $status = 'active';
            }
        }

        ClientbaseAccount::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'customer_uuid' => $uuid,
                'status' => $status,
                'customer_record_json' => $record !== [] ? $record : null,
                'customer_record_synced_at' => now(),
            ]
        );
    }

    /**
     * Evita POST /v3/customers duplicado quando o contacto já existe na ClientBase:
     * espelho do superadmin ({@see Client::portal_user_id}) ou CRM «próprio» do comerciante (mesmo e-mail).
     */
    private function reuseExistingClientbaseCustomerUuid(User $merchant, Client $client): ?string
    {
        $client->loadMissing('portalUser');
        $portal = $client->portalUser;
        if ($portal !== null && filled($portal->clientbase_customer_uuid)) {
            return (string) $portal->clientbase_customer_uuid;
        }

        if ((int) $client->user_id === (int) $merchant->id
            && filled($merchant->clientbase_customer_uuid)
            && filled($client->email)
            && strcasecmp(trim((string) $client->email), trim((string) $merchant->email)) === 0) {
            return (string) $merchant->clientbase_customer_uuid;
        }

        return null;
    }

    private function ensureCustomerUuid(User $merchant, Client $client, ?string $groupUuid): string
    {
        if (filled($client->clientbase_uuid)) {
            return (string) $client->clientbase_uuid;
        }

        $reuse = $this->reuseExistingClientbaseCustomerUuid($merchant, $client);
        if ($reuse !== null && $reuse !== '') {
            $client->forceFill(['clientbase_uuid' => $reuse])->save();

            return $reuse;
        }

        if (! filled($client->email)) {
            throw new \RuntimeException('Preencha o e-mail do cliente para sincronizar com a integração.');
        }

        $phone = $this->normalizeBrazilPhone($client->phone);
        if ($phone === null) {
            throw new \RuntimeException('Preencha o telefone do cliente para sincronizar com a integração.');
        }

        $payload = $this->buildCreateCustomerPayload($client, $phone, $groupUuid);

        $response = $this->requestWithUser($merchant, 'post', '/v3/customers', $payload);
        $this->assertApiSuccess($response);

        $record = $response->json('record');
        $uuid = is_array($record) && isset($record['uuid']) ? (string) $record['uuid'] : '';

        if ($uuid === '') {
            throw new \RuntimeException('Não foi possível obter o UUID do cliente na API remota.');
        }

        $client->forceFill(['clientbase_uuid' => $uuid])->save();

        return $uuid;
    }

    /**
     * Cria o contacto (customer) na ClientBase ao cadastrar um cliente CRM, se ainda não existir UUID remoto.
     *
     * @see https://api.clientbase.com.br/doc#tag/Customers
     */
    public function createCustomerRecordIfMissing(User $merchant, Client $client): void
    {
        if ((int) $client->user_id !== (int) $merchant->id) {
            return;
        }

        if (! filter_var(config('services.clientbase.customers_sync_on_create', true), FILTER_VALIDATE_BOOL)) {
            return;
        }

        $rawPath = trim((string) config('services.clientbase.customers_path', '/v3/customers'));
        if ($rawPath === '') {
            return;
        }

        if ($this->getUserApiToken($merchant) === null) {
            return;
        }

        if (filled($client->clientbase_uuid)) {
            return;
        }

        $groupUuid = $merchant->resolvedClientBaseCustomerGroupUuid();
        $this->ensureCustomerUuid($merchant, $client->fresh(), $groupUuid);
    }

    /**
     * Remove o contacto (customer) na ClientBase quando o comerciante apaga o cliente CRM local.
     *
     * @see https://api.clientbase.com.br/doc#tag/Customers
     */
    public function deleteCustomerRecord(User $merchant, Client $client): void
    {
        if ((int) $client->user_id !== (int) $merchant->id) {
            return;
        }

        if (! filter_var(config('services.clientbase.customers_delete_on_destroy', true), FILTER_VALIDATE_BOOL)) {
            return;
        }

        $rawPath = trim((string) config('services.clientbase.customers_path', '/v3/customers'));
        if ($rawPath === '') {
            return;
        }

        if (trim((string) ($merchant->clientbase_api_token ?? '')) === '') {
            return;
        }

        $uuid = trim((string) ($client->clientbase_uuid ?? ''));
        if ($uuid === '') {
            return;
        }

        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;
        $urlPath = rtrim($path, '/').'/'.rawurlencode($uuid);

        $this->deleteAsMasterSuccessful($urlPath);
    }

    /**
     * Atualiza o contacto (customer) na ClientBase após editar o cliente CRM local (PATCH …/{uuid}).
     *
     * @see https://api.clientbase.com.br/doc#tag/Customers
     */
    public function updateCustomerRecord(User $merchant, Client $client): void
    {
        if ((int) $client->user_id !== (int) $merchant->id) {
            return;
        }

        if (! filter_var(config('services.clientbase.customers_sync_on_update', true), FILTER_VALIDATE_BOOL)) {
            return;
        }

        $rawPath = trim((string) config('services.clientbase.customers_path', '/v3/customers'));
        if ($rawPath === '') {
            return;
        }

        if (trim((string) ($merchant->clientbase_api_token ?? '')) === '') {
            return;
        }

        $uuid = trim((string) ($client->clientbase_uuid ?? ''));
        if ($uuid === '') {
            return;
        }

        if (! filled($client->email)) {
            return;
        }

        $phone = $this->normalizeBrazilPhone($client->phone);
        if ($phone === null) {
            return;
        }

        $groupUuid = $merchant->resolvedClientBaseCustomerGroupUuid();
        $payload = $this->buildCreateCustomerPayload($client, $phone, $groupUuid);

        $extra = config('services.clientbase.customers_update_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;
        $urlPath = rtrim($path, '/').'/'.rawurlencode($uuid);

        $response = $this->requestWithUser($merchant, 'patch', $urlPath, $payload);
        $this->assertApiSuccess($response);
    }

    /**
     * Corpo conforme POST /v3/customers (campos do schema público).
     *
     * @return array<string, mixed>
     */
    private function buildCreateCustomerPayload(Client $client, string $phone, ?string $customerGroupUuid): array
    {
        $document = $this->onlyDigits($client->document);

        $payload = [
            'name' => $client->name,
            'nickname' => $this->nicknameFromName($client->name),
            'email' => $client->email,
            'phone' => $phone,
            'addresses_attributes' => $this->addressesAttributesV3($client),
            'contacts_attributes' => [
                [
                    'name' => $client->name,
                    'email' => $client->email,
                    'phone' => $phone,
                    'contact_type' => 'PRINCIPAL',
                    'annotations' => '',
                    'notifications' => [
                        'billings' => true,
                        'nfse' => true,
                        'announcements' => true,
                        'contracts' => true,
                    ],
                ],
            ],
            'required' => null,
        ];

        if ($customerGroupUuid !== null && $customerGroupUuid !== '') {
            $payload['customer_groups_uuid'] = $customerGroupUuid;
        }

        if ($document !== '') {
            $payload['document'] = $document;
        }

        return $payload;
    }

    /**
     * Corpo POST /v3/customers para um utilizador Unnicapay recém-registado (sem modelo Client).
     *
     * @return array<string, mixed>
     */
    private function buildCreateCustomerPayloadFromUser(User $user, string $phone, ?string $customerGroupUuid): array
    {
        $document = $this->onlyDigits($user->document);
        if ($document === '') {
            $document = $this->onlyDigits((string) config('services.clientbase.registration_default_document', '52998224725'));
        }

        $payload = [
            'name' => $user->name,
            'nickname' => $this->nicknameFromName($user->name),
            'email' => $user->email,
            'phone' => $phone,
            'document' => $document,
            'addresses_attributes' => $this->addressesAttributesV3ForSignup(),
            'contacts_attributes' => [
                [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $phone,
                    'contact_type' => 'PRINCIPAL',
                    'annotations' => 'Registo Unnicapay',
                    'notifications' => [
                        'billings' => true,
                        'nfse' => true,
                        'announcements' => true,
                        'contracts' => true,
                    ],
                ],
            ],
            'required' => null,
        ];

        if ($customerGroupUuid !== null && $customerGroupUuid !== '') {
            $payload['customer_groups_uuid'] = $customerGroupUuid;
        }

        return $payload;
    }

    /**
     * Endereço mínimo quando o utilizador ainda não preencheu dados no perfil.
     *
     * @return list<array<string, string>>
     */
    private function addressesAttributesV3ForSignup(): array
    {
        return [[
            'street' => 'Não informado',
            'number' => 'S/N',
            'complement' => '',
            'neighborhood' => 'Não informado',
            'city' => 'Não informado',
            'state' => 'SP',
            'postal_code' => '01001-000',
        ]];
    }

    /**
     * Multa, juros, desconto em dia e regra de negativação Serasa (metadados + campos da API quando aplicável).
     *
     * @param  array<string, string>  $base
     * @return array<string, string>
     */
    private function chargeCommercialTermsMetadata(Charge $charge, array $base): array
    {
        $fine = $charge->fine_percent;
        $int = $charge->interest_percent_month;
        $disc = $charge->on_time_discount_percent;
        $base['unnicapay_fine_percent'] = $fine !== null && (string) $fine !== '' ? (string) $fine : '';
        $base['unnicapay_interest_percent_month'] = $int !== null && (string) $int !== '' ? (string) $int : '';
        $base['unnicapay_on_time_discount_percent'] = $disc !== null && (string) $disc !== '' ? (string) $disc : '';
        $base['unnicapay_serasa_negativation_enabled'] = $charge->serasa_negativation_enabled ? '1' : '0';
        $base['unnicapay_serasa_negativation_after_days'] = (string) max(1, (int) ($charge->serasa_negativation_after_days ?? 15));

        return array_merge($base, $this->chargeExtraBillingMetadata($charge));
    }

    /**
     * Metadados opcionais: taxa de adesão (first_amount), primeira mensalidade e URL pós-pagamento.
     *
     * @return array<string, string>
     */
    private function chargeExtraBillingMetadata(Charge $charge): array
    {
        $out = [
            'unnicapay_first_payment_delay_mode' => (string) ($charge->first_payment_delay_mode ?? ''),
            'unnicapay_first_payment_custom_date' => $charge->first_payment_custom_date?->format('Y-m-d') ?? '',
        ];
        if ($charge->first_amount !== null && (float) $charge->first_amount > 0) {
            $out['unnicapay_first_amount'] = (string) round((float) $charge->first_amount, 2);
        }
        $url = trim((string) ($charge->custom_output_url ?? ''));
        if ($url !== '') {
            $out['unnicapay_custom_output_url'] = $url;
        }

        return $out;
    }

    /**
     * Corpo conforme POST Product Links (`charge_type`, `billing_items_attributes`, `payment_type`, recorrência, etc.).
     *
     * @see https://api.clientbase.com.br/doc#tag/Product-Links
     *
     * @return array<string, mixed>
     */
    private function buildProductLinkPayload(
        User $merchant,
        Charge $charge,
        Client $client,
        string $customerUuid,
        string $paymentType,
        ?string $productUuid,
        ?string $groupUuid
    ): array {
        $amount = round((float) $charge->amount, 2);
        $title = $charge->title ?: ('Cobrança #'.$charge->id.' — '.$client->name);
        $description = $charge->description ?: ($charge->category ?: 'Cobrança Unnicapay #'.$charge->id);
        $billingDescription = $description;

        $dueDay = max(1, min(28, (int) $charge->due_date->format('d')));

        $today = now()->startOfDay();
        $dueStart = $charge->due_date->copy()->startOfDay();
        $limitDays = (int) $today->diffInDays($dueStart, false);
        if ($limitDays < 1) {
            $limitDays = 30;
        }
        $limitDays = max(1, min(365, $limitDays));

        $isRecurrent = $charge->charge_kind === 'recorrente';
        $isParcelamento = $charge->charge_kind === 'parcelamento';
        $isCarne = $charge->charge_kind === 'carne';
        $frequency = $this->normalizeProductLinkFrequency((string) ($charge->recurrence_frequency ?: 'monthly'));
        $cycles = max(1, (int) ($charge->recurrence_total_cycles ?: 12));

        $finePct = round((float) ($charge->fine_percent ?? 0), 4);
        $interestPct = round((float) ($charge->interest_percent_month ?? 0), 4);
        $discountPct = round((float) ($charge->on_time_discount_percent ?? 0), 4);
        
        $interestPolicy = $charge->interest_policy ?: ($finePct > 0 || $interestPct > 0 ? 'percentage' : 'no_interest');
        $discountPolicy = $charge->discount_policy ?: ($discountPct > 0 ? 'percentage' : 'no_discount');

        $interestFee = $interestPolicy === 'percentage' ? $interestPct : 0.0;
        $interestFine = $interestPolicy === 'percentage' ? $finePct : 0.0;

        $billingItem = [
            'amount_unit' => $amount,
            'amount_billed' => $amount,
            'quantity' => 1,
            'description' => Str::limit($description, 255),
            'enable_customer_select_quantity' => false,
        ];

        if ($productUuid !== null && $productUuid !== '') {
            $billingItem['product_uuid'] = $productUuid;
        }

        $portalSubdomain = config('services.clientbase.portal_subdomain');
        $portalSubdomain = is_string($portalSubdomain) && trim($portalSubdomain) !== '' ? trim($portalSubdomain) : null;

        $payload = [
            'title' => Str::limit($title, 255),
            'description' => Str::limit($description, 500),
            'billing_description' => Str::limit($charge->billing_description ?: $billingDescription, 500),
            'customer_uuid' => $customerUuid,
            'message' => $charge->message ?: 'Cobrança criada via Unnicapay.',
            'custom_output_url' => $charge->custom_output_url ?: '',
            'quantity' => (int) ($charge->quantity ?: 1),
            'enable_customer_select_quantity' => (bool) ($charge->enable_customer_select_quantity ?? false),
            'quantity_default' => (int) ($charge->quantity_default ?: 1),
            'send_customer_welcome' => (bool) ($charge->send_customer_welcome ?? config('services.clientbase.send_customer_welcome', false)),
            'tags' => $charge->tags ?: '',
            'subdomain' => $charge->subdomain ?: $portalSubdomain,
            'cupom' => $charge->cupom ?: '',
            'payment_type' => $paymentType,
            'interest_policy' => $interestPolicy,
            'interest_fee' => $interestFee,
            'interest_fine' => $interestFine,
            'discount_policy' => $discountPolicy,
            'discount_amount' => $discountPolicy === 'percentage' ? $discountPct : 0.0,
            'bonus_policy' => $charge->bonus_policy ?: 'no_bonus',
            'nfse_policy' => $charge->nfse_policy ?: 'no_nfse',
            'limit_days_for_payment' => (int) ($charge->limit_days_for_payment ?: $limitDays),
            'due_day' => (int) ($charge->due_day ?: $dueDay),
            'due_type' => $charge->due_type ?: ($isRecurrent || $isParcelamento || $isCarne ? 'due_day' : 'immediate_charge'),
            'prorated_charge' => (bool) ($charge->prorated_charge ?? false),
            'metadata' => $this->chargeCommercialTermsMetadata($charge, [
                'source' => 'unnicapay',
                'campaign' => 'integration',
                'unnicapay_charge_id' => (string) $charge->id,
                'unnicapay_client_id' => (string) $client->id,
                'unnicapay_user_id' => (string) $merchant->id,
                'unnicapay_tenant_id' => (string) $merchant->id,
            ]),
            'billing_items_attributes' => [$billingItem],
        ];

        if ($charge->first_amount !== null && (float)$charge->first_amount > 0) {
            $payload['first_amount'] = round((float)$charge->first_amount, 2);
        }

        if ($portalSubdomain !== null) {
            $payload['subdomain'] = $portalSubdomain;
        }

        if ($groupUuid !== null) {
            $payload['customer_group_uuid'] = $groupUuid;
            // Doc: lista separada por ; (ex.: "uuid1;uuid2")
            $payload['customer_groups_uuids'] = $groupUuid;
        }

        if ($productUuid !== null && $productUuid !== '') {
            $payload['product_uuid'] = $productUuid;
        }

        if ($isRecurrent) {
            $payload['charge_type'] = 'recurrent';
            $payload['frequency'] = $frequency;
            $payload['total_cycles'] = $cycles;
            $payload['due_type'] = 'immediate_charge';
        } elseif ($isParcelamento || $isCarne) {
            $installments = max(2, (int) ($charge->recurrence_total_cycles ?: 2));
            $payload['charge_type'] = 'recurrent';
            $payload['frequency'] = 'monthly';
            $payload['total_cycles'] = $installments;
            $payload['due_type'] = 'immediate_charge_and_specified_charge';
            $payload['metadata']['unnicapay_charge_kind'] = $isCarne ? 'carne' : 'parcelamento';
            if ($isCarne) {
                $payload['title'] = Str::limit('Carnê #'.$charge->id.' — '.$client->name, 255);
            } else {
                $payload['title'] = Str::limit('Parcelamento #'.$charge->id.' — '.$client->name, 255);
            }
        } else {
            $payload['charge_type'] = 'single';
            $payload['frequency'] = 'monthly';
            $payload['total_cycles'] = 1;
            $payload['due_type'] = 'immediate_charge';
        }

        $payments = $this->buildPaymentsBlock($paymentType);
        if ($payments !== []) {
            $payload['payments'] = $payments;
        }

        return $payload;
    }

    /**
     * Valores usuais na doc: monthly, quarterly, yearly (recorrente); weekly quando aplicável.
     */
    private function normalizeProductLinkFrequency(string $raw): string
    {
        $v = strtolower(trim($raw));

        return match ($v) {
            'monthly', 'quarterly', 'yearly', 'weekly' => $v,
            default => 'monthly',
        };
    }

    /**
     * Extrai UUID e URL do checkout a partir da resposta do POST Product Links.
     *
     * @param  array<string, mixed>  $json
     * @return array{uuid: string, link: string}
     */
    private function extractProductLinkFromApiResponse(array $json): array
    {
        $record = Arr::get($json, 'record');
        $record = is_array($record) ? $record : [];

        $uuid = Arr::get($record, 'uuid');
        if (! is_string($uuid) || $uuid === '') {
            $uuid = Arr::get($json, 'uuid');
        }
        if (! is_string($uuid) || $uuid === '') {
            $uuid = Arr::get($json, 'data.uuid');
        }

        $link = Arr::get($record, 'link');
        if (! is_string($link) || $link === '') {
            $link = Arr::get($record, 'url');
        }
        if (! is_string($link) || $link === '') {
            $link = Arr::get($record, 'checkout_url');
        }
        if (! is_string($link) || $link === '') {
            $link = Arr::get($json, 'link');
        }

        return [
            'uuid' => is_string($uuid) ? $uuid : '',
            'link' => is_string($link) ? $link : '',
        ];
    }

    /**
     * @return list<array<string, int|string>>
     */
    private function buildPaymentsBlock(string $paymentType): array
    {
        if (! str_contains($paymentType, 'credit_card')) {
            return [];
        }

        return [[
            'payment_type' => 'credit_card',
            'max_installments' => 12,
            'max_installments_without_fee' => 3,
        ]];
    }

    private function nicknameFromName(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return 'Cliente';
        }
        $parts = preg_split('/\s+/', $name, 2, PREG_SPLIT_NO_EMPTY);

        return Str::limit($parts[0] ?? $name, 120, '');
    }

    /**
     * Endereço conforme addresses_attributes em POST /v3/customers (sem country_code no schema público).
     *
     * @return list<array<string, string>>
     */
    private function addressesAttributesV3(Client $client): array
    {
        $postal = substr($this->onlyDigits($client->zip_code), 0, 8);

        return [[
            'street' => $client->street !== null && trim((string) $client->street) !== '' ? trim((string) $client->street) : 'Não informado',
            'number' => $client->number !== null && trim((string) $client->number) !== '' ? trim((string) $client->number) : 'S/N',
            'complement' => $client->complement !== null ? trim((string) $client->complement) : '',
            'neighborhood' => $client->neighborhood !== null && trim((string) $client->neighborhood) !== '' ? trim((string) $client->neighborhood) : 'Não informado',
            'city' => $client->city !== null && trim((string) $client->city) !== '' ? trim((string) $client->city) : 'Não informado',
            'state' => $this->stateForApi($client->state),
            'postal_code' => $this->formatBrazilPostalCode($postal),
        ]];
    }

    /** CEP como nos exemplos da API (ex.: 01001-000). */
    private function formatBrazilPostalCode(string $digits): string
    {
        $d = substr(preg_replace('/\D/', '', $digits) ?? '', 0, 8);
        if (strlen($d) !== 8) {
            return strlen($d) >= 5 ? substr($d, 0, 5).'-'.substr($d, 5) : ($d !== '' ? $d : '00000-000');
        }

        return substr($d, 0, 5).'-'.substr($d, 5, 3);
    }

    private function stateForApi(?string $state): string
    {
        if ($state === null || trim($state) === '') {
            return 'SP';
        }

        return Str::limit(trim($state), 32, '');
    }

    private function paymentTypeStringForMerchant(User $merchant): string
    {
        // Ordem como na documentação: boleto;pix;credit_card
        $parts = [];
        if ($merchant->allow_payment_boleto) {
            $parts[] = 'boleto';
        }
        if ($merchant->allow_payment_pix) {
            $parts[] = 'pix';
        }
        if ($merchant->allow_payment_cartao) {
            $parts[] = 'credit_card';
        }
        if ($merchant->allow_payment_bolepix) {
            $parts[] = 'bolepix';
        }

        return implode(';', $parts);
    }

    private function normalizeBrazilPhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '55') && strlen($digits) >= 12) {
            return '+'.$digits;
        }

        if (strlen($digits) >= 10) {
            return '+55'.$digits;
        }

        return '+'.$digits;
    }

    private function onlyDigits(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return preg_replace('/\D+/', '', $value) ?? '';
    }

    /**
     * POST com JWT explícito (ex.: registo de utilizadores na subconta definida em .env).
     *
     * @param  array<string, mixed>  $data
     */
    private function postWithPlainToken(string $bearerToken, string $path, array $data): Response
    {
        return $this->requestWithBearer($bearerToken, 'post', $path, $data);
    }

    /**
     * FIX: requestWithMaster() foi completamente removido.
     * TODAS as operações devem usar requestWithUser($user) com token individual.
     * Isso força isolamento de dados por usuário.
     * @throws RuntimeException sempre
     */
    private function requestWithMaster(string $verb, string $path, array $data = []): Response
    {
        throw new \RuntimeException(
            'requestWithMaster foi removido em favor de isolamento total por usuário. '
            .'Use requestWithUser($merchant) para operações que precisam $merchant.'
        );
    }

    /**
     * Faz requisição à API ClientBase usando o token do usuário (não o token master).
     * Cada usuário deve ter seu próprio token configurado.
     */
    private function requestWithUser(User $user, string $verb, string $path, array $data = []): Response
    {
        $token = $this->getUserApiToken($user);
        if ($token === null) {
            throw new \RuntimeException('Token ClientBase não configurado para este usuário. Defina o token nas Integrações do seu perfil.');
        }

        return $this->requestWithBearer($token, $verb, $path, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function requestWithBearer(string $bearerToken, string $verb, string $path, array $data = []): Response
    {
        $base = rtrim((string) config('services.clientbase.base_url'), '/');
        $url = $base.$path;
        $timeout = (int) config('services.clientbase.timeout', 45);

        $pending = Http::timeout($timeout)
            ->acceptJson()
            ->withToken($bearerToken);

        return match (strtolower($verb)) {
            'get' => $pending->get($url),
            'post' => $pending->asJson()->post($url, $data),
            'put' => $pending->asJson()->put($url, $data),
            'patch' => $pending->asJson()->patch($url, $data),
            'delete' => $pending->delete($url),
            default => throw new \InvalidArgumentException('Verbo HTTP inválido: '.$verb),
        };
    }

    /**
     * DEPRECATED: Helper method para POST com JWT MASTER foi removido.
     * Use requestWithUser($user, ...) para todas as operações.
     * Operações de simulação de parcelamento devem passar $merchant.
     * @throws RuntimeException
     */
    public function postAsMasterSuccessful(string $path, array $data): array
    {
        throw new \RuntimeException('postAsMasterSuccessful() foi removido. Use requestWithUser($merchant) para cada operação.');
    }

    /**
     * Cria ou atualiza o produto na ClientBase (POST/PATCH) a partir do catálogo local (plano, produto ou serviço).
     *
     * @see https://api.clientbase.com.br/doc#tag/Products
     */
    public function syncCatalogProduct(User $merchant, Plano|Produto|Servico $item): void
    {
        $rawPath = trim((string) config('services.clientbase.products_path', '/v3/products'));
        if ($rawPath === '') {
            return;
        }

        if (! $merchant->canSyncChargesToClientBase()) {
            return;
        }

        if ($this->getUserApiToken($merchant) === null) {
            return;
        }

        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;

        $payload = $this->buildCatalogProductPayload($item);
        $extra = config('services.clientbase.products_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        $existingUuid = trim((string) ($item->clientbase_product_uuid ?? ''));

        if ($existingUuid !== '') {
            $urlPath = rtrim($path, '/').'/'.rawurlencode($existingUuid);
            $response = $this->requestWithUser($merchant, 'patch', $urlPath, $payload);
            $this->assertApiSuccess($response);

            return;
        }

        $response = $this->requestWithUser($merchant, 'post', $path, $payload);
        $this->assertApiSuccess($response);

        $json = $response->json();
        $json = is_array($json) ? $json : [];
        $uuid = $this->extractProductUuidFromApiResponse($json);

        if ($uuid === '') {
            throw new \RuntimeException('Resposta da API remota sem UUID do produto (catálogo).');
        }

        $item->forceFill(['clientbase_product_uuid' => $uuid])->save();
    }

    /**
     * Remove o produto na ClientBase ao apagar o registo local, se configurado.
     *
     * @see https://api.clientbase.com.br/doc#tag/Products
     */
    public function deleteCatalogProductOnClientBase(User $merchant, Plano|Produto|Servico $item): void
    {
        if (! filter_var(config('services.clientbase.products_delete_on_destroy', false), FILTER_VALIDATE_BOOL)) {
            return;
        }

        $rawPath = trim((string) config('services.clientbase.products_path', '/v3/products'));
        if ($rawPath === '') {
            return;
        }

        if (! $merchant->canSyncChargesToClientBase()) {
            return;
        }

        $uuid = trim((string) ($item->clientbase_product_uuid ?? ''));
        if ($uuid === '') {
            return;
        }

        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;
        $urlPath = rtrim($path, '/').'/'.rawurlencode($uuid);

        $response = $this->requestWithUser($merchant, 'delete', $urlPath);
        if ($response->status() === 404) {
            return;
        }

        $this->assertApiSuccess($response);
    }

    /**
     * Corpo alinhado ao schema público Products (nome, descrição, SKU, valor, ativo).
     *
     * @return array<string, mixed>
     */
    private function buildCatalogProductPayload(Plano|Produto|Servico $item): array
    {
        $active = match (true) {
            $item instanceof Servico => $item->status === Servico::STATUS_ATIVO,
            $item instanceof Produto => $item->status === Produto::STATUS_ATIVO,
            default => $item->status === Plano::STATUS_ATIVO,
        };

        $payload = [
            'name' => $item->nome,
            'amount' => round((float) $item->valor, 2),
            'active' => $active,
        ];

        if ($item->description !== null && trim((string) $item->description) !== '') {
            $payload['description'] = trim((string) $item->description);
        }

        if ($item->sku !== null && trim((string) $item->sku) !== '') {
            $payload['sku'] = trim((string) $item->sku);
        }

        $idKey = match (true) {
            $item instanceof Servico => 'unnicapay_servico_id',
            $item instanceof Produto => 'unnicapay_produto_id',
            default => 'unnicapay_plano_id',
        };

        $payload['metadata'] = [
            'source' => 'unnicapay',
            $idKey => (string) $item->id,
            'unnicapay_user_id' => (string) $item->user_id,
            'unnicapay_has_adhesion_fee' => $item->has_adhesion_fee ? '1' : '0',
            'unnicapay_adhesion_fee' => $item->has_adhesion_fee && $item->adhesion_fee !== null
                ? (string) round((float) $item->adhesion_fee, 2)
                : '',
            'unnicapay_first_payment_delay_mode' => (string) ($item->first_payment_delay_mode ?? ''),
            'unnicapay_first_payment_custom_date' => $item->first_payment_custom_date?->format('Y-m-d') ?? '',
            'unnicapay_redirect_after_payment_url' => trim((string) ($item->redirect_after_payment_url ?? '')),
        ];

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function extractProductUuidFromApiResponse(array $json): string
    {
        $record = Arr::get($json, 'record');
        $record = is_array($record) ? $record : [];

        $uuid = Arr::get($record, 'uuid');
        if (! is_string($uuid) || $uuid === '') {
            $uuid = Arr::get($json, 'uuid');
        }
        if (! is_string($uuid) || $uuid === '') {
            $uuid = Arr::get($json, 'data.uuid');
        }
        if (! is_string($uuid) || $uuid === '') {
            $uuid = Arr::get($json, 'product.uuid');
        }

        return is_string($uuid) ? $uuid : '';
    }

    /**
     * Reverte/estorna uma transação de pagamento na ClientBase (Transactions).
     *
     * @see https://api.clientbase.com.br/doc#tag/Transactions/paths/~1v1~1transactions~1%7Bpayment_uuid%7D~1reverse/post
     *
     * @param  array<string, mixed>  $body  Corpo opcional exigido pela versão da API (pode ser `[]`).
     * @return array<string, mixed>
     */
    public function reverseTransaction(string $paymentUuid, array $body = []): array
    {
        $paymentUuid = trim($paymentUuid);
        if ($paymentUuid === '') {
            throw new \InvalidArgumentException('payment_uuid é obrigatório.');
        }

        $segment = rawurlencode($paymentUuid);
        $path = '/v1/transactions/'.$segment.'/reverse';

        return $this->postAsMasterSuccessful($path, $body);
    }

    /**
     * Cancela um pagamento direto já realizado.
     *
     * DELETE /v1/pagamentos/{uuid}/pagamento_direto
     */
    public function cancelDirectPayment(User $merchant, string $paymentUuid): array
    {
        $paymentUuid = trim($paymentUuid);
        if ($paymentUuid === '') {
            throw new \InvalidArgumentException('UUID de pagamento é obrigatório.');
        }

        if ($this->getUserApiToken($merchant) === null) {
            throw new \RuntimeException('API token ClientBase não configurado para cancelar pagamento direto.');
        }

        $template = trim((string) config('services.clientbase.direct_payment_cancel_path_template', '/v1/pagamentos/{uuid}/pagamento_direto'));
        if ($template === '') {
            throw new \RuntimeException('Caminho de cancelamento de pagamento direto não configurado.');
        }

        $path = str_replace('{uuid}', rawurlencode($paymentUuid), $template);
        $path = str_starts_with($path, '/') ? $path : '/'.$path;

        $response = $this->requestWithUser($merchant, 'delete', $path);
        if ($response->status() === 404) {
            throw new \RuntimeException('Pagamento direto não encontrado na integração (404).');
        }
        $this->assertApiSuccess($response);

        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    /**
     * Realiza pagamento de uma fatura via cartão de crédito.
     *
     * POST /v1/transações/cartão_de_cobrança
     *
     * @param  array{
     *     holder_name:string,
     *     card_number:string,
     *     expiration_month:string,
     *     expiration_year:string,
     *     cvv:string
     * }  $card
     * @return array<string, mixed>
     */
    public function chargeBillingWithCreditCard(User $merchant, Charge $charge, array $card): array
    {
        if ((int) $charge->user_id !== (int) $merchant->id) {
            throw new \RuntimeException('Cobrança não pertence ao utilizador autenticado.');
        }
        if (! $merchant->canSyncChargesToClientBase()) {
            throw new \RuntimeException('A integração de pagamentos não está disponível para a sua conta.');
        }
        if ($this->getUserApiToken($merchant) === null) {
            throw new \RuntimeException('API token ClientBase não configurado.');
        }

        $billingUuid = trim((string) ($charge->clientbase_product_link_uuid ?? ''));
        if ($billingUuid === '') {
            throw new \RuntimeException('Esta cobrança não possui UUID de faturamento remoto.');
        }

        $path = trim((string) config('services.clientbase.billings_charge_card_path', '/v1/transações/cartão_de_cobrança'));
        if ($path === '') {
            throw new \RuntimeException('Caminho de pagamento por cartão não configurado.');
        }
        $path = str_starts_with($path, '/') ? $path : '/'.$path;

        $payload = [
            'billing_uuid' => $billingUuid,
            'holder_name' => trim((string) ($card['holder_name'] ?? '')),
            'card_number' => preg_replace('/\D+/', '', (string) ($card['card_number'] ?? '')) ?? '',
            'expiration_month' => trim((string) ($card['expiration_month'] ?? '')),
            'expiration_year' => trim((string) ($card['expiration_year'] ?? '')),
            'cvv' => preg_replace('/\D+/', '', (string) ($card['cvv'] ?? '')) ?? '',
        ];

        $extra = config('services.clientbase.billings_charge_card_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        $response = $this->requestWithUser($merchant, 'post', $path, $payload);
        $this->assertApiSuccess($response);

        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    /**
     * Cria ou atualiza recorrência na ClientBase (tag Recurrences). Campos espelham product_links recorrentes:
     * frequency, total_cycles, due_day, due_type.
     *
     * Configure `CLIENTBASE_RECURRENCES_PATH` (ex.: /v1/recurrences) conforme o path exato da sua versão da API.
     */
    public function syncSubscriptionRecurrence(User $merchant, Subscription $subscription): void
    {
        if ($this->billingCreateV3Enabled()) {
            $this->pushSubscriptionBillingCreateV3($merchant, $subscription);

            return;
        }

        $pathConfig = config('services.clientbase.recurrences_path');
        if (! $merchant->canSyncChargesToClientBase()) {
            return;
        }

        $subscription->loadMissing(['client', 'plano']);

        $client = $subscription->client;
        if ($client === null) {
            throw new \RuntimeException('Cliente não encontrado para sincronizar a recorrência.');
        }

        $groupUuid = $merchant->resolvedClientBaseCustomerGroupUuid();
        $customerUuid = $this->ensureCustomerUuid($merchant, $client, $groupUuid);

        $normalizedPathConfig = trim((string) $pathConfig);
        if ($normalizedPathConfig === '' || str_contains(strtolower($normalizedPathConfig), 'product_links')) {
            $this->syncSubscriptionViaRecurringProductLink($merchant, $subscription, $customerUuid);

            return;
        }

        $path = '/'.ltrim(trim($normalizedPathConfig, '/'), '/');

        $freq = $subscription->recurrence_frequency
            ?: Subscription::clientBaseFrequencyFromPlan((string) $subscription->plan);
        $cycles = max(1, min(240, (int) ($subscription->total_cycles ?? 12)));
        $dueDay = (int) ($subscription->due_day ?? 1);
        if ($dueDay < 1 || $dueDay > 28) {
            $dueDay = max(1, min(28, (int) ($subscription->next_charge_date?->format('d') ?: 1)));
        }

        $payload = [
            'customer_uuid' => $customerUuid,
            'amount' => round((float) $subscription->amount, 2),
            'frequency' => $freq,
            'total_cycles' => $cycles,
            'due_day' => $dueDay,
            'due_type' => 'due_day',
            'metadata' => [
                'source' => 'unnicapay',
                'unnicapay_subscription_id' => (string) $subscription->id,
                'unnicapay_user_id' => (string) $merchant->id,
            ],
        ];

        $extra = config('services.clientbase.recurrences_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        $existingUuid = trim((string) ($subscription->clientbase_recurrence_uuid ?? ''));

        if ($existingUuid !== '') {
            $urlPath = $path.'/'.rawurlencode($existingUuid);
            try {
                $response = $this->requestWithUser($merchant, 'patch', $urlPath, $payload);
                $this->assertApiSuccess($response);

                return;
            } catch (\Throwable $e) {
                if (! str_contains($e->getMessage(), 'HTTP 404')) {
                    throw $e;
                }
            }
        }

        try {
            $response = $this->requestWithUser($merchant, 'post', $path, $payload);
            $this->assertApiSuccess($response);
            $json = $response->json();
            $json = is_array($json) ? $json : [];
        } catch (\Throwable $e) {
            if (! str_contains($e->getMessage(), 'HTTP 404')) {
                throw $e;
            }
            $this->syncSubscriptionViaRecurringProductLink($merchant, $subscription, $customerUuid);

            return;
        }

        $uuid = Arr::get($json, 'record.uuid');
        if (! is_string($uuid) || $uuid === '') {
            $uuid = Arr::get($json, 'uuid');
        }
        if (! is_string($uuid) || $uuid === '') {
            throw new \RuntimeException('Resposta da API remota sem UUID de recorrência (record.uuid).');
        }

        $subscription->forceFill(['clientbase_recurrence_uuid' => $uuid])->save();
    }

    /**
     * Cria/atualiza assinatura usando POST/PATCH de faturamento v3.
     */
    private function pushSubscriptionBillingCreateV3(User $merchant, Subscription $subscription): void
    {
        if (! $merchant->canSyncChargesToClientBase()) {
            return;
        }
        if ($this->getUserApiToken($merchant) === null) {
            return;
        }

        $subscription->loadMissing(['client', 'plano']);
        $client = $subscription->client;
        if ($client === null) {
            throw new \RuntimeException('Cliente não encontrado para sincronizar a assinatura.');
        }

        $groupUuid = $merchant->resolvedClientBaseCustomerGroupUuid();
        $customerUuid = $this->ensureCustomerUuid($merchant, $client, $groupUuid);
        $dueDate = $subscription->next_charge_date?->format('Y-m-d') ?: now()->format('Y-m-d');
        $cycles = max(1, min(240, (int) ($subscription->total_cycles ?? 12)));
        $description = 'Assinatura #'.$subscription->id.' via Unnicapay';

        $payload = [
            'customers_uuid' => $customerUuid,
            'amount_billed' => round((float) $subscription->amount, 2),
            'due_date' => $dueDate,
            'competence_date' => $dueDate,
            'description' => $description,
            'interest_policy' => 'market',
            'discount_policy' => 'no_discount',
            'total_cycles' => $cycles,
            'payments' => $this->buildBillingCreatePayments($merchant, round((float) $subscription->amount, 2), null, true),
            'nfse_policy' => 'no_nfse',
            'metadata' => [
                'source' => 'unnicapay',
                'unnicapay_subscription_id' => (string) $subscription->id,
                'unnicapay_user_id' => (string) $merchant->id,
                'unnicapay_plan' => (string) $subscription->plan,
            ],
        ];

        $extra = config('services.clientbase.billings_create_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        $rawPath = trim((string) config('services.clientbase.billings_create_path', '/v3/faturamento'));
        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;

        $existing = trim((string) ($subscription->clientbase_recurrence_uuid ?? ''));
        if ($existing !== '') {
            $updateTemplate = trim((string) config('services.clientbase.billings_update_path_template', '/v3/billings/{uuid}'));
            $updatePath = str_replace('{uuid}', rawurlencode($existing), $updateTemplate);
            $updatePath = str_starts_with($updatePath, '/') ? $updatePath : '/'.$updatePath;
            try {
                $response = $this->requestWithUser($merchant, 'patch', $updatePath, $payload);
                $this->assertApiSuccess($response);

                return;
            } catch (\Throwable $e) {
                if (! str_contains($e->getMessage(), 'HTTP 404')) {
                    throw $e;
                }
            }
        }

        $response = $this->requestWithUser($merchant, 'post', $path, $payload);
        $this->assertApiSuccess($response);
        $json = $response->json();
        $json = is_array($json) ? $json : [];
        $extracted = $this->extractBillingFromCreateResponse($json);
        $uuid = $extracted['billing_uuid'];
        if ($uuid === '') {
            throw new \RuntimeException('Resposta da API sem UUID de faturamento para assinatura.');
        }

        $subscription->forceFill(['clientbase_recurrence_uuid' => $uuid])->save();
    }

    private function syncSubscriptionViaRecurringProductLink(User $merchant, Subscription $subscription, string $customerUuid): void
    {
        $paymentType = $this->paymentTypeStringForMerchant($merchant);
        if ($paymentType === '') {
            throw new \RuntimeException('Ative pelo menos um meio PIX, Boleto ou Cartão no perfil para criar assinatura remota.');
        }

        $title = 'Assinatura #'.$subscription->id;
        $amount = round((float) $subscription->amount, 2);
        $freq = $subscription->recurrence_frequency ?: Subscription::clientBaseFrequencyFromPlan((string) $subscription->plan);
        $cycles = max(1, min(240, (int) ($subscription->total_cycles ?? 12)));
        $dueDay = (int) ($subscription->due_day ?? 1);
        if ($dueDay < 1 || $dueDay > 28) {
            $dueDay = max(1, min(28, (int) ($subscription->next_charge_date?->format('d') ?: 1)));
        }

        $payload = [
            'title' => $title,
            'description' => $title.' via Unnicapay',
            'billing_description' => $title,
            'customer_uuid' => $customerUuid,
            'payment_type' => $paymentType,
            'charge_type' => 'recurrent',
            'frequency' => $freq,
            'total_cycles' => $cycles,
            'due_day' => $dueDay,
            'due_type' => 'immediate_charge',
            'metadata' => [
                'source' => 'unnicapay',
                'unnicapay_subscription_id' => (string) $subscription->id,
                'unnicapay_user_id' => (string) $merchant->id,
            ],
            'billing_items_attributes' => [[
                'amount_unit' => $amount,
                'amount_billed' => $amount,
                'quantity' => 1,
                'description' => $title,
                'enable_customer_select_quantity' => false,
            ]],
        ];

        $path = '/v3/product_links';
        $existingUuid = trim((string) ($subscription->clientbase_recurrence_uuid ?? ''));

        if ($existingUuid !== '') {
            $urlPath = $path.'/'.rawurlencode($existingUuid);
            $response = $this->requestWithUser($merchant, 'patch', $urlPath, $payload);
            $this->assertApiSuccess($response);

            return;
        }

        $response = $this->requestWithUser($merchant, 'post', $path, $payload);
        $this->assertApiSuccess($response);
        $json = $response->json();
        $json = is_array($json) ? $json : [];
        $extracted = $this->extractProductLinkFromApiResponse($json);
        $uuid = $extracted['uuid'];

        if ($uuid === '') {
            throw new \RuntimeException('Resposta da API remota sem UUID de assinatura (product link recorrente).');
        }

        $subscription->forceFill(['clientbase_recurrence_uuid' => $uuid])->save();
    }

    /**
     * Envia estado da assinatura para a ClientBase (PATCH), se configurado.
     */
    public function pushSubscriptionRecurrenceStatus(User $merchant, Subscription $subscription, string $subscriptionStatus): void
    {
        if (! filter_var(config('services.clientbase.recurrences_sync_status', false), FILTER_VALIDATE_BOOL)) {
            return;
        }

        $pathConfig = config('services.clientbase.recurrences_path');
        if ($pathConfig === null || trim((string) $pathConfig) === '') {
            return;
        }

        if (! $merchant->canSyncChargesToClientBase()) {
            return;
        }

        $uuid = trim((string) ($subscription->clientbase_recurrence_uuid ?? ''));
        if ($uuid === '') {
            return;
        }

        $remote = match ($subscriptionStatus) {
            Subscription::STATUS_ATIVA => 'active',
            Subscription::STATUS_PAUSADA => 'paused',
            Subscription::STATUS_CANCELADA => 'cancelled',
            default => null,
        };

        if ($remote === null) {
            return;
        }

        $path = '/'.ltrim(trim((string) $pathConfig, '/'), '/');
        $urlPath = $path.'/'.rawurlencode($uuid);

        $body = array_merge(
            ['status' => $remote],
            config('services.clientbase.recurrences_status_payload_extra') ?: []
        );

        $response = $this->requestWithUser($merchant, 'patch', $urlPath, $body);
        $this->assertApiSuccess($response);
    }

    /**
     * DEPRECATED: Helper method para GET com JWT MASTER foi removido.
     * Use requestWithUser($user, 'get', ...) para todas as operações.
     * @throws RuntimeException
     */
    public function getAsMasterSuccessful(string $path, array $query = []): array
    {
        throw new \RuntimeException('getAsMasterSuccessful() foi removido. Use requestWithUser($merchant,  \'get\', ...) para cada operação.');
    }

    /**
     * DEPRECATED: Helper method para DELETE com JWT MASTER foi removido.
     * Use requestWithUser($user, 'delete', ...) para todas as operações.
     * @throws RuntimeException
     */
    public function deleteAsMasterSuccessful(string $path): void
    {
        throw new \RuntimeException('deleteAsMasterSuccessful() foi removido. Use requestWithUser($merchant, \'delete\', ...) para cada operação.');
    }

    /**
     * Lista de bancos para select (GET /v1/banks).
     *
     * @return list<array<string, mixed>>
     */
    public function listBanksCatalog(): array
    {
        $rawPath = trim((string) config('services.clientbase.banks_list_path', '/v1/banks'));
        if ($rawPath === '') {
            return [];
        }

        if (ClientBaseMaster::apiToken() === null) {
            return [];
        }

        $json = $this->getAsMasterSuccessful($rawPath);

        return $this->normalizeClientBaseRecordsList($json);
    }

    /**
     * Contas bancárias associadas ao customer do utilizador (GET com filtro).
     *
     * @return list<array<string, mixed>>
     */
    public function listBankAccountsForUser(User $user): array
    {
        $rawPath = trim((string) config('services.clientbase.bank_accounts_path', '/v3/bank_accounts'));
        if ($rawPath === '') {
            return [];
        }

        $customerUuid = trim((string) ($user->clientbase_customer_uuid ?? ''));
        if ($customerUuid === '') {
            return [];
        }

        if ($this->getUserApiToken($user) === null) {
            return [];
        }

        $query = array_merge(
            ['customer_uuid' => $customerUuid],
            config('services.clientbase.bank_accounts_list_query_extra') ?: []
        );

        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;
        if ($query !== []) {
            $path .= (str_contains($path, '?') ? '&' : '?').http_build_query($query);
        }

        $response = $this->requestWithUser($user, 'get', $path);
        $this->assertApiSuccess($response);
        $json = $response->json();

        return $this->normalizeClientBaseRecordsList(is_array($json) ? $json : []);
    }

    /**
     * Cria conta bancária na ClientBase (POST).
     *
     * @param  array<string, mixed>  $validated  Campos do formulário do perfil
     * @return array<string, mixed>
     */
    public function createBankAccountForUser(User $user, array $validated): array
    {
        $rawPath = trim((string) config('services.clientbase.bank_accounts_path', '/v3/bank_accounts'));
        if ($rawPath === '') {
            throw new \RuntimeException('Caminho de contas bancárias da API não configurado no servidor.');
        }

        $customerUuid = trim((string) ($user->clientbase_customer_uuid ?? ''));
        if ($customerUuid === '') {
            throw new \RuntimeException(
                'É necessário o UUID do contacto na integração (customer). Confirme o registo automático ou o vínculo em Integrações.'
            );
        }

        if ($this->getUserApiToken($user) === null) {
            throw new \RuntimeException('API token ClientBase não configurado.');
        }

        $typeRaw = strtolower(trim((string) ($validated['account_type'] ?? 'corrente')));
        $accountType = match ($typeRaw) {
            'poupanca', 'poupança', 'savings' => 'savings',
            default => 'checking',
        };

        $payload = [
            'customer_uuid' => $customerUuid,
            'bank_code' => trim((string) $validated['bank_code']),
            'agency' => trim((string) $validated['agency']),
            'account' => trim((string) $validated['account']),
            'account_digit' => isset($validated['account_digit']) ? trim((string) $validated['account_digit']) : '',
            'account_type' => $accountType,
        ];

        if (isset($validated['holder_name']) && trim((string) $validated['holder_name']) !== '') {
            $payload['holder_name'] = trim((string) $validated['holder_name']);
        }
        if (isset($validated['holder_document']) && preg_replace('/\D+/', '', (string) $validated['holder_document']) !== '') {
            $payload['holder_document'] = preg_replace('/\D+/', '', (string) $validated['holder_document']);
        }
        if (isset($validated['pix_key']) && trim((string) $validated['pix_key']) !== '') {
            $payload['pix_key'] = trim((string) $validated['pix_key']);
        }

        $extra = config('services.clientbase.bank_accounts_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;

        $response = $this->requestWithUser($user, 'post', $path, $payload);
        $this->assertApiSuccess($response);
        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    /**
     * Remove conta bancária na ClientBase (DELETE …/{uuid}).
     */
    public function deleteBankAccountForUser(User $user, string $uuid): void
    {
        $uuid = trim($uuid);
        if ($uuid === '') {
            throw new \InvalidArgumentException('UUID inválido.');
        }

        $rawPath = trim((string) config('services.clientbase.bank_accounts_path', '/v3/bank_accounts'));
        if ($rawPath === '') {
            throw new \RuntimeException('Caminho de contas bancárias da API não configurado no servidor.');
        }

        $customerUuid = trim((string) ($user->clientbase_customer_uuid ?? ''));
        if ($customerUuid === '') {
            throw new \RuntimeException('UUID do contacto na integração em falta.');
        }

        if ($this->getUserApiToken($user) === null) {
            throw new \RuntimeException('API token ClientBase não configurado.');
        }

        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;
        $urlPath = rtrim($path, '/').'/'.rawurlencode($uuid);

        $response = $this->requestWithUser($user, 'delete', $urlPath);
        if ($response->status() === 404) {
            return;
        }
        $this->assertApiSuccess($response);
    }

    /**
     * Cria ou atualiza conta a pagar na API remota (contas a pagar).
     */
    public function syncAccountsPayableRecord(User $merchant, ContaPagar $conta): void
    {
        $rawPath = trim((string) config('services.clientbase.accounts_payable_path', '/v3/accounts_payable'));
        if ($rawPath === '') {
            return;
        }

        if (! $merchant->canSyncAccountsPayableToClientBase()) {
            return;
        }

        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;
        $payload = $this->buildAccountsPayablePayload($merchant, $conta);

        $extra = config('services.clientbase.accounts_payable_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        $existingUuid = trim((string) ($conta->clientbase_accounts_payable_uuid ?? ''));

        if ($existingUuid !== '') {
            $urlPath = rtrim($path, '/').'/'.rawurlencode($existingUuid);
            $response = $this->requestWithUser($merchant, 'patch', $urlPath, $payload);
            $this->assertApiSuccess($response);

            return;
        }

        $response = $this->requestWithUser($merchant, 'post', $path, $payload);
        $this->assertApiSuccess($response);

        $json = $response->json();
        $json = is_array($json) ? $json : [];
        $uuid = $this->extractAccountsPayableUuidFromResponse($json);

        if ($uuid === '') {
            throw new \RuntimeException('Resposta da API remota sem UUID (contas a pagar).');
        }

        $conta->forceFill(['clientbase_accounts_payable_uuid' => $uuid])->save();
    }

    /**
     * Remove conta a pagar na ClientBase (DELETE), se configurado e existir UUID.
     *
     * @see https://api.clientbase.com.br/doc#tag/Accounts-Payable
     */
    public function deleteAccountsPayableRecord(User $merchant, ContaPagar $conta): void
    {
        if (! filter_var(config('services.clientbase.accounts_payable_delete_on_destroy', true), FILTER_VALIDATE_BOOL)) {
            return;
        }

        $rawPath = trim((string) config('services.clientbase.accounts_payable_path', '/v3/accounts_payable'));
        if ($rawPath === '') {
            return;
        }

        if (! $merchant->canSyncAccountsPayableToClientBase()) {
            return;
        }

        $uuid = trim((string) ($conta->clientbase_accounts_payable_uuid ?? ''));
        if ($uuid === '') {
            return;
        }

        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;
        $urlPath = rtrim($path, '/').'/'.rawurlencode($uuid);

        $this->deleteAsMasterSuccessful($urlPath);
    }

    /**
     * Corpo alinhado ao schema Accounts Payable (amount, due_date, creditor, status, descontos/juros, documento…).
     *
     * @return array<string, mixed>
     */
    private function buildAccountsPayablePayload(User $merchant, ContaPagar $conta): array
    {
        $customerUuid = trim((string) ($merchant->clientbase_customer_uuid ?? ''));

        $eff = $conta->effectiveStatus();
        $remoteStatus = match ($eff) {
            ContaPagar::STATUS_PAGO => 'paid',
            ContaPagar::STATUS_VENCIDO => 'overdue',
            default => 'pending',
        };

        $net = round((float) $conta->valor - (float) $conta->discount_amount + (float) $conta->interest_amount, 2);
        if ($net < 0) {
            $net = 0.0;
        }

        $payload = [
            'customer_uuid' => $customerUuid,
            'description' => $conta->descricao,
            'amount' => round((float) $conta->valor, 2),
            'net_amount' => $net,
            'due_date' => $conta->data_vencimento->format('Y-m-d'),
            'status' => $remoteStatus,
            'payee_name' => $conta->fornecedor,
            'category' => $conta->categoria,
            'discount_amount' => round((float) $conta->discount_amount, 2),
            'interest_amount' => round((float) $conta->interest_amount, 2),
            'metadata' => [
                'source' => 'unnicapay',
                'unnicapay_conta_pagar_id' => (string) $conta->id,
                'unnicapay_user_id' => (string) $merchant->id,
            ],
        ];

        if ($conta->document_number !== null && trim((string) $conta->document_number) !== '') {
            $payload['document_number'] = trim((string) $conta->document_number);
            $payload['invoice_number'] = trim((string) $conta->document_number);
        }

        if ($conta->supplier_document !== null && preg_replace('/\D+/', '', (string) $conta->supplier_document) !== '') {
            $payload['supplier_document'] = preg_replace('/\D+/', '', (string) $conta->supplier_document);
            $payload['payee_document'] = $payload['supplier_document'];
        }

        if ($conta->notes !== null && trim((string) $conta->notes) !== '') {
            $payload['notes'] = trim((string) $conta->notes);
        }

        if ($conta->status === ContaPagar::STATUS_PAGO && $conta->data_pagamento !== null) {
            $payload['payment_date'] = $conta->data_pagamento->format('Y-m-d');
            $payload['paid_at'] = $conta->data_pagamento->toIso8601String();
        }

        if ($conta->payment_method !== null && trim((string) $conta->payment_method) !== '') {
            $payload['payment_method'] = trim((string) $conta->payment_method);
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function extractAccountsPayableUuidFromResponse(array $json): string
    {
        $record = Arr::get($json, 'record');
        $record = is_array($record) ? $record : [];

        $uuid = Arr::get($record, 'uuid');
        if (! is_string($uuid) || $uuid === '') {
            $uuid = Arr::get($json, 'uuid');
        }
        if (! is_string($uuid) || $uuid === '') {
            $uuid = Arr::get($json, 'data.uuid');
        }

        return is_string($uuid) ? $uuid : '';
    }

    /**
     * @param  array<string, mixed>  $json
     * @return list<array<string, mixed>>
     */
    private function normalizeClientBaseRecordsList(array $json): array
    {
        $raw = $json['records'] ?? $json['data'] ?? null;
        if (is_array($raw) && $raw !== []) {
            return array_is_list($raw) ? $raw : [$raw];
        }

        if (isset($json['record']) && is_array($json['record'])) {
            $r = $json['record'];

            return isset($r[0]) && is_array($r[0]) ? $r : [$r];
        }

        return [];
    }

    /**
     * Montante bruto da cobrança (atributo em BD ou valor já cast) para interpretação consistente com formatos BR.
     */
    private function rawChargeAmountForParsing(Charge $charge): mixed
    {
        $attrs = $charge->getAttributes();

        return array_key_exists('amount', $attrs) ? $attrs['amount'] : $charge->amount;
    }

    /**
     * Converte texto/número de montante para reais (2 casas), incluindo «1.234,56» e vírgula decimal.
     */
    private function parseAmountToReaisFloat(mixed $raw): float
    {
        if ($raw === null || $raw === '') {
            return 0.0;
        }
        if (is_int($raw) || is_float($raw)) {
            $f = (float) $raw;

            return is_finite($f) ? round($f, 2) : 0.0;
        }
        if (is_object($raw) && method_exists($raw, '__toString')) {
            $raw = (string) $raw;
        }
        if (! is_string($raw)) {
            return 0.0;
        }
        $t = trim($raw);
        if ($t === '') {
            return 0.0;
        }
        if (preg_match('/^\d{1,3}(\.\d{3})+,\d+$/', $t)) {
            return round((float) str_replace(['.', ','], ['', '.'], $t), 2);
        }
        if (preg_match('/^\d+,\d+$/', $t)) {
            return round((float) str_replace(',', '.', $t), 2);
        }
        if (is_numeric($t)) {
            return round((float) $t, 2);
        }
        $cleaned = preg_replace('/[^0-9.,-]/', '', $t);
        if (preg_match('/^\d{1,3}(\.\d{3})+,\d+$/', $cleaned)) {
            return round((float) str_replace(['.', ','], ['', '.'], $cleaned), 2);
        }
        if (preg_match('/^\d+,\d+$/', $cleaned)) {
            return round((float) str_replace(',', '.', $cleaned), 2);
        }
        if ($cleaned !== '' && is_numeric($cleaned)) {
            return round((float) $cleaned, 2);
        }

        return 0.0;
    }

    /**
     * Valor em reais (validado) antes de POST /v3/customers e /v1/billings/direct_pay — falha cedo se inválido.
     */
    private function resolveDirectPayAmountReais(Charge $charge): float
    {
        $reais = $this->parseAmountToReaisFloat($this->rawChargeAmountForParsing($charge));
        $reais = max(0.0, $reais);

        if ($reais <= 0.0) {
            throw new \RuntimeException(
                'Valor da cobrança inválido ou zero. Informe um montante maior que zero antes de sincronizar com a integração.'
            );
        }

        $min = (float) config('services.clientbase.billings_direct_pay_min_reais', 0.01);
        if ($min > 0 && $reais + 0.00001 < $min) {
            throw new \RuntimeException(
                'Valor da cobrança abaixo do mínimo permitido pela integração (mín. R$ '.number_format($min, 2, ',', '.').').'
            );
        }

        return $reais;
    }

    /**
     * Valor enviado para cobrança direta (amount_billed/amount_paid), em reais.
     */
    private function formatDirectPayChargeValue(Charge $charge): float
    {
        $reais = $this->resolveDirectPayAmountReais($charge);
        // Float estável em 2 casas (evita 99.899999999 em JSON).
        return (float) number_format($reais, 2, '.', '');
    }

    private function billingsDirectPayEnabled(): bool
    {
        if (! filter_var(config('services.clientbase.billings_direct_pay_enabled', true), FILTER_VALIDATE_BOOL)) {
            return false;
        }

        return trim((string) config('services.clientbase.billings_direct_pay_path', '/v1/billings/direct_pay')) !== '';
    }

    private function billingCreateV3Enabled(): bool
    {
        if (! filter_var(config('services.clientbase.billings_create_enabled', true), FILTER_VALIDATE_BOOL)) {
            return false;
        }

        return trim((string) config('services.clientbase.billings_create_path', '/v3/faturamento')) !== '';
    }

    /**
     * POST /v3/faturamento — criação de fatura única/recorrente.
     */
    private function pushBillingCreateV3(User $merchant, Charge $charge): void
    {
        $client = $charge->client;
        if ($client === null) {
            throw new \RuntimeException('Cliente não encontrado para sincronizar com a integração.');
        }

        $groupUuid = $merchant->resolvedClientBaseCustomerGroupUuid();
        $customerUuid = $this->ensureCustomerUuid($merchant, $client, $groupUuid);

        $description = trim((string) ($charge->billing_description ?: $charge->description ?: $charge->category ?: ('Cobrança Unnicapay #'.$charge->id)));
        $dueDate = $charge->due_date?->format('Y-m-d') ?: now()->format('Y-m-d');
        $amountReais = $this->formatDirectPayChargeValue($charge);
        $cycles = match ((string) ($charge->charge_kind ?? 'unica')) {
            'parcelamento', 'carne', 'recorrente' => max(1, (int) ($charge->recurrence_total_cycles ?: 1)),
            default => 1,
        };

        // Calcular valores separados para desconto, juros e multa
        $amountDiscount = round($amountReais * (max(0, (float) ($charge->on_time_discount_percent ?? 0)) / 100), 2);
        $amountInterest = round($amountReais * (max(0, (float) ($charge->interest_percent_month ?? 0)) / 100), 2);
        $amountFine = round($amountReais * (max(0, (float) ($charge->fine_percent ?? 0)) / 100), 2);

        // Montar estruture de customer_attributes completo com address
        $customerAttributes = [
            'name' => (string) ($client->name ?? ''),
            'email' => (string) ($client->email ?? ''),
            'document' => (string) ($client->document ?? ''),
            'phone_number' => (string) ($client->phone ?? ''),
            'address' => [
                'street' => (string) ($client->street ?? ''),
                'number' => (string) ($client->number ?? ''),
                'complement' => (string) ($client->complement ?? ''),
                'neighborhood' => (string) ($client->neighborhood ?? ''),
                'city' => (string) ($client->city ?? ''),
                'state' => (string) ($client->state ?? ''),
                'zip_code' => (string) ($client->zip_code ?? ''),
            ]
        ];

        // Notificações: usar valores da cobrança ou defaults
        $notification = [
            'email' => (bool) ($charge->notification_email ?? true),
            'sms' => (bool) ($charge->notification_sms ?? false),
            'whatsapp' => (bool) ($charge->notification_whatsapp ?? true),
        ];

        // Montar payload completo com TODOS os campos obrigatórios
        $payload = [
            'external_reference' => (string) ($charge->external_reference ?: ''),
            'customers_uuid' => $customerUuid,
            'customer_attributes' => $customerAttributes,
            'amount_billed' => $amountReais,
            'amount_discount' => $amountDiscount,
            'amount_interest' => $amountInterest,
            'amount_fine' => $amountFine,
            'due_date' => $dueDate,
            'competence_date' => $dueDate,
            'description' => Str::limit($description, 500),
            'interest_policy' => $this->mapBillingV3InterestPolicy((string) ($charge->interest_policy ?? 'no_interest')),
            'interest_fee' => round((float) ($charge->interest_percent_month ?? 0), 2),
            'interest_fine' => round((float) ($charge->fine_percent ?? 0), 2),
            'discount_policy' => $this->mapBillingV3DiscountPolicy((string) ($charge->discount_policy ?? 'no_discount')),
            'installments' => $cycles,
            'total_cycles' => $cycles,
            'payments' => $this->buildBillingCreatePayments($merchant, $amountReais, $charge),
            'notification' => $notification,
            'nfse_policy' => (string) ($charge->nfse_policy ?: 'no_nfse'),
            'billing_items_attributes' => [[
                'amount_unit' => $amountReais,
                'description' => Str::limit($description, 255),
                'amount_billed' => $amountReais,
                'quantity' => max(1, (int) ($charge->quantity ?: 1)),
                'enable_customer_select_quantity' => false,
            ]],
            'metadata' => array_merge([
                'source' => 'unnicapay',
                'unnicapay_charge_id' => (string) $charge->id,
                'unnicapay_client_id' => (string) $client->id,
                'unnicapay_user_id' => (string) $merchant->id,
                'unnicapay_charge_kind' => (string) ($charge->charge_kind ?? 'unica'),
            ], $this->chargeExtraBillingMetadata($charge)),
            // Negativation sempre estruturado (obrigatório)
            'negativation' => [
                'days_to_negativation' => max(1, (int) ($charge->serasa_negativation_after_days ?? 15)),
            ],
        ];

        if (! empty($charge->tags)) {
            $payload['tags'] = (string) $charge->tags;
        }

        // Se serasa habilitado, reforçar negativation
        if ((bool) ($charge->serasa_negativation_enabled ?? false)) {
            $payload['negativation'] = [
                'days_to_negativation' => max(1, (int) ($charge->serasa_negativation_after_days ?? 15)),
            ];
        }

        if ($payload['discount_policy'] === 'tiers' && round((float) ($charge->on_time_discount_percent ?? 0), 2) > 0) {
            $payload['discounts_attributes'] = [[
                'days' => 1,
                'amount' => round((float) ($charge->on_time_discount_percent ?? 0), 2),
                'kind' => 'percentage',
            ]];
        }

        $extra = config('services.clientbase.billings_create_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        $rawPath = trim((string) config('services.clientbase.billings_create_path', '/v3/faturamento'));
        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;

        $response = $this->requestWithUser($merchant, 'post', $path, $payload);
        $this->assertApiSuccess($response);

        $json = $response->json();
        $json = is_array($json) ? $json : [];
        $extracted = $this->extractBillingFromCreateResponse($json);
        if ($extracted['checkout_url'] === '') {
            throw new \RuntimeException('Resposta inválida da API (faturamento: checkout_url ausente).');
        }

        $resolvedCheckoutUrl = $this->resolveCheckoutUrl(
            $extracted['checkout_url'],
            $extracted['billing_uuid'],
            (string) ($charge->clientbase_checkout_url ?? '')
        );

        $charge->forceFill([
            'clientbase_product_link_uuid' => $extracted['billing_uuid'] !== '' ? $extracted['billing_uuid'] : $charge->clientbase_product_link_uuid,
            'clientbase_checkout_url' => $resolvedCheckoutUrl,
            'clientbase_payment_uuid' => $extracted['payment_uuid'] !== '' ? $extracted['payment_uuid'] : $charge->clientbase_payment_uuid,
        ])->save();
    }

    private function mapBillingV3InterestPolicy(string $policy): string
    {
        $p = strtolower(trim($policy));

        return match ($p) {
            'market' => 'market',
            'percentage', 'custom', 'personalizado', 'customized' => 'custom',
            default => 'no_interest',
        };
    }

    private function mapBillingV3DiscountPolicy(string $policy): string
    {
        $p = strtolower(trim($policy));

        return match ($p) {
            'percentage', 'tiers', 'niveis', 'níveis' => 'tiers',
            default => 'no_discount',
        };
    }

    /**
     * Monta o array `payments` do POST de faturamento conforme o meio escolhido na cobrança (modal) e o tipo (única, recorrente, etc.).
     *
     * @return list<array<string, int|string>>
     */
    private function buildBillingCreatePayments(User $merchant, float $amountBilled, ?Charge $charge = null, bool $forSubscriptionRecurrence = false): array
    {
        if ($forSubscriptionRecurrence) {
            return [['payment_type' => 'credit_card_recurring']];
        }

        if ($charge === null) {
            return [['payment_type' => 'pix']];
        }

        $this->assertMerchantAllowsChargePaymentMethod($merchant, (string) $charge->payment_method);

        $key = $this->normalizeChargePaymentMethodKey((string) $charge->payment_method);
        $kind = (string) ($charge->charge_kind ?? 'unica');

        return match ($key) {
            'pix' => [['payment_type' => 'pix']],
            'boleto' => [['payment_type' => 'boleto']],
            'ted' => [['payment_type' => $this->billingPaymentTypeForTed()]],
            'cartao' => $this->buildBillingCreatePaymentsForCard($merchant, $amountBilled, $kind, $charge),
            default => throw new \RuntimeException(
                'Meio de pagamento não mapeado para a integração: '.trim((string) $charge->payment_method)
            ),
        };
    }

    private function billingPaymentTypeForTed(): string
    {
        $t = trim((string) config('services.clientbase.billings_payment_type_for_ted', 'bank_transfer'));

        return $t !== '' ? $t : 'bank_transfer';
    }

    private function assertMerchantAllowsChargePaymentMethod(User $merchant, string $paymentMethod): void
    {
        $key = $this->normalizeChargePaymentMethodKey($paymentMethod);
        $allowed = match ($key) {
            'pix' => (bool) $merchant->allow_payment_pix,
            'boleto' => (bool) $merchant->allow_payment_boleto,
            'ted' => (bool) $merchant->allow_payment_ted,
            'cartao' => (bool) $merchant->allow_payment_cartao,
            default => false,
        };

        if (! $allowed) {
            throw new \RuntimeException(
                'O meio de pagamento desta cobrança não está ativo no seu perfil. Atualize o perfil ou altere o meio na cobrança.'
            );
        }
    }

    /**
     * Normaliza valores do formulário: PIX, Boleto, Cartão, TED.
     */
    private function normalizeChargePaymentMethodKey(string $paymentMethod): string
    {
        $m = mb_strtolower(trim($paymentMethod));

        if ($m === '') {
            return '';
        }
        if (str_contains($m, 'pix')) {
            return 'pix';
        }
        if (str_contains($m, 'boleto')) {
            return 'boleto';
        }
        if (str_contains($m, 'ted')) {
            return 'ted';
        }
        if (str_contains($m, 'cart') || str_contains($m, 'crédito') || str_contains($m, 'credito')) {
            return 'cartao';
        }

        return '';
    }

    /**
     * @return list<array<string, int|string>>
     */
    private function buildBillingCreatePaymentsForCard(User $merchant, float $amountBilled, string $kind, Charge $charge): array
    {
        if ($kind === 'recorrente') {
            return [['payment_type' => 'credit_card_recurring']];
        }

        $includeCard = filter_var(config('services.clientbase.billings_create_include_credit_card_installments', true), FILTER_VALIDATE_BOOL);
        $minParcela = (float) config('services.clientbase.billings_installment_min_installment_reais', 5.0);
        $minParcela = max(0.01, $minParcela);

        if (! $includeCard) {
            throw new \RuntimeException(
                'Cartão parcelado está desativado na integração (CLIENTBASE_BILLINGS_CREATE_INCLUDE_CREDIT_CARD_INSTALLMENTS).'
            );
        }

        if ($kind === 'parcelamento' || $kind === 'carne') {
            $wanted = max(2, (int) ($charge->recurrence_total_cycles ?? 2));
            $configuredMax = max(1, min(24, (int) config('services.clientbase.billings_create_max_installments', 12)));
            $maxByAmount = $amountBilled > 0
                ? max(1, (int) floor($amountBilled / $minParcela))
                : $configuredMax;
            $maxInstallments = min($configuredMax, $maxByAmount, $wanted);

            $withoutFeeCfg = max(0, min(24, (int) config('services.clientbase.billings_create_max_installments_without_fee', 3)));
            $maxWithoutFee = min($withoutFeeCfg, $maxInstallments);

            return [[
                'payment_type' => 'credit_card_installments',
                'max_installments' => max(1, $maxInstallments),
                'max_installments_without_fee' => $maxWithoutFee,
            ]];
        }

        if ($amountBilled + 0.000001 < $minParcela) {
            throw new \RuntimeException(
                'Cartão parcelado exige valor total de pelo menos R$ '.number_format($minParcela, 2, ',', '.')
                .' nesta integração. Escolha PIX ou boleto no modal ou aumente o valor.'
            );
        }

        $configuredMax = max(1, min(24, (int) config('services.clientbase.billings_create_max_installments', 12)));
        $maxByAmount = $amountBilled > 0
            ? max(1, (int) floor($amountBilled / $minParcela))
            : $configuredMax;
        $maxInstallments = min($configuredMax, $maxByAmount);

        $withoutFeeCfg = max(0, min(24, (int) config('services.clientbase.billings_create_max_installments_without_fee', 3)));
        $maxWithoutFee = min($withoutFeeCfg, $maxInstallments);

        return [[
            'payment_type' => 'credit_card_installments',
            'max_installments' => $maxInstallments,
            'max_installments_without_fee' => $maxWithoutFee,
        ]];
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array{billing_uuid: string, payment_uuid: string, checkout_url: string}
     */
    private function extractBillingFromCreateResponse(array $json): array
    {
        $record = Arr::get($json, 'record');
        if (! is_array($record)) {
            $records = Arr::get($json, 'records');
            if (is_array($records) && isset($records[0]) && is_array($records[0])) {
                $record = $records[0];
            } else {
                $record = [];
            }
        }

        $payment = Arr::get($record, 'payment');
        $payment = is_array($payment) ? $payment : [];

        $billingUuid = $this->firstNonEmptyApiString([
            Arr::get($record, 'uuid'),
            Arr::get($record, 'id'),
            Arr::get($json, 'billing.uuid'),
        ]);

        $paymentUuid = $this->firstNonEmptyApiString([
            Arr::get($record, 'payment_uuid'),
            Arr::get($payment, 'uuid'),
            Arr::get($payment, 'id'),
            Arr::get($json, 'payment.uuid'),
        ]);

        $checkoutUrl = $this->firstNonEmptyApiString([
            Arr::get($record, 'link'),
            Arr::get($record, 'url'),
            Arr::get($record, 'checkout_url'),
            Arr::get($record, 'invoice_url'),
            Arr::get($record, 'bank_slip_url'),
        ]);

        return [
            'billing_uuid' => $billingUuid,
            'payment_uuid' => $paymentUuid,
            'checkout_url' => $checkoutUrl,
        ];
    }

    /**
     * POST /v1/billings/direct_pay — corpo em snake_case alinhado à tag Billings (fundir JSON extra via .env).
     *
     * @see https://api.clientbase.com.br/doc#tag/Billings/paths/~1v1~1billings~1direct_pay/post
     */
    private function pushBillingDirectPay(User $merchant, Charge $charge): void
    {
        $client = $charge->client;
        if ($client === null) {
            throw new \RuntimeException('Cliente não encontrado para sincronizar com a integração.');
        }

        // Valida o montante antes de POST /v3/customers (evita contacto criado na ClientBase e falha depois no direct_pay).
        $this->resolveDirectPayAmountReais($charge);

        $groupUuid = $merchant->resolvedClientBaseCustomerGroupUuid();
        $customerUuid = $this->ensureCustomerUuid($merchant, $client, $groupUuid);

        $description = $charge->category
            ? (string) $charge->category
            : 'Cobrança Unnicapay #'.$charge->id;

        $amountReais = $this->formatDirectPayChargeValue($charge);
        $paidDate = $charge->paid_at?->format('Y-m-d') ?: now()->format('Y-m-d');

        $payload = [
            'customer_uuid' => $customerUuid,
            'amount_billed' => $amountReais,
            'due_date' => $charge->due_date->format('Y-m-d'),
            'date_paid' => $paidDate,
            'amount_paid' => $amountReais,
            'direct_type' => $this->mapChargePaymentMethodToDirectPayDirectType((string) $charge->payment_method),
            'description' => Str::limit($description, 500),
            'comment' => 'Unnicapay charge #'.$charge->id,
        ];

        Log::debug('ClientBase DirectPay Payload', ['payload' => $payload]);

        $extra = config('services.clientbase.billings_direct_pay_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        // O merge recursivo do .env não pode substituir montantes calculados.
        $payload['amount_billed'] = $amountReais;
        $payload['amount_paid'] = $amountReais;

        $this->assertDirectPayPayloadIsValid($payload);

        $rawPath = trim((string) config('services.clientbase.billings_direct_pay_path', '/v1/billings/direct_pay'));
        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;

        try {
            $response = $this->requestWithUser($merchant, 'post', $path, $payload);
            $this->assertApiSuccess($response);
        } catch (\Throwable $e) {
            Log::error('ClientBase DirectPay API Error', [
                'charge_id' => $charge->id,
                'payload' => $payload,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }

        $json = $response->json();
        $json = is_array($json) ? $json : [];

        $extracted = $this->extractDirectPayBillingFromResponse($json);

        if ($extracted['checkout_url'] === '') {
            throw new \RuntimeException('Resposta inválida da API (direct_pay: checkout_url ausente).');
        }

        $charge->forceFill([
            'clientbase_product_link_uuid' => $extracted['billing_uuid'] !== '' ? $extracted['billing_uuid'] : $charge->clientbase_product_link_uuid,
            'clientbase_checkout_url' => $extracted['checkout_url'],
            'clientbase_payment_uuid' => $extracted['payment_uuid'] !== '' ? $extracted['payment_uuid'] : $charge->clientbase_payment_uuid,
        ])->save();
    }

    /**
     * Cria faturas em lote na ClientBase (POST /v3/faturamento/lote).
     *
     * @param  list<Charge>  $charges
     * @return array{sent:int, linked:int, message:?string}
     */
    public function createBillingsBatch(User $merchant, array $charges): array
    {
        if (! $merchant->canSyncChargesToClientBase()) {
            throw new \RuntimeException('A integração de pagamentos não está disponível para a sua conta.');
        }
        if ($this->getUserApiToken($merchant) === null) {
            throw new \RuntimeException('Token ClientBase não configurado para este usuário. Defina nas Integrações do seu perfil.');
        }
        if ($charges === []) {
            return ['sent' => 0, 'linked' => 0, 'message' => null];
        }

        $path = trim((string) config('services.clientbase.billings_batch_create_path', '/v3/faturamento/lote'));
        if ($path === '') {
            throw new \RuntimeException('Caminho de criação em lote não configurado.');
        }
        $path = str_starts_with($path, '/') ? $path : '/'.$path;

        $items = [];
        $byChargeId = [];
        $groupUuid = $merchant->resolvedClientBaseCustomerGroupUuid();
        foreach ($charges as $charge) {
            if (! $charge instanceof Charge) {
                continue;
            }
            if ((int) $charge->user_id !== (int) $merchant->id) {
                continue;
            }
            if (($charge->charge_kind ?? 'unica') !== 'unica') {
                continue;
            }

            $charge->loadMissing('client');
            $client = $charge->client;
            if ($client === null) {
                continue;
            }
            $customerUuid = $this->ensureCustomerUuid($merchant, $client, $groupUuid);
            $dueDate = $charge->due_date?->format('Y-m-d') ?: now()->format('Y-m-d');
            $description = trim((string) ($charge->billing_description ?: $charge->description ?: $charge->category ?: ('Cobrança #'.$charge->id)));

            $item = [
                'customer_uuid' => $customerUuid,
                'amount_billed' => round((float) $charge->amount, 2),
                'description' => Str::limit($description, 500),
                'due_date' => $dueDate,
                'competence_date' => $dueDate,
                'metadata' => [
                    'source' => 'unnicapay',
                    'unnicapay_charge_id' => (string) $charge->id,
                    'unnicapay_user_id' => (string) $merchant->id,
                ],
            ];

            $itemExtra = config('services.clientbase.billings_batch_item_payload_extra');
            if (is_array($itemExtra) && $itemExtra !== []) {
                $item = array_replace_recursive($item, $itemExtra);
            }

            $items[] = $item;
            $byChargeId[(int) $charge->id] = $charge;
        }

        if ($items === []) {
            return ['sent' => 0, 'linked' => 0, 'message' => null];
        }

        $payload = ['billings' => $items];
        $extra = config('services.clientbase.billings_batch_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        $response = $this->requestWithUser($merchant, 'post', $path, $payload);
        $this->assertApiSuccess($response);

        $json = $response->json();
        $json = is_array($json) ? $json : [];
        $recordsRaw = Arr::get($json, 'records');
        $records = is_array($recordsRaw) ? $recordsRaw : [];

        $linked = 0;
        foreach ($records as $record) {
            if (! is_array($record)) {
                continue;
            }
            $chargeId = (int) Arr::get($record, 'metadata.unnicapay_charge_id', 0);
            if ($chargeId <= 0 || ! isset($byChargeId[$chargeId])) {
                continue;
            }
            $billingUuid = trim((string) (Arr::get($record, 'uuid') ?? ''));
            $checkout = trim((string) (Arr::get($record, 'link') ?? Arr::get($record, 'url') ?? Arr::get($record, 'checkout_url') ?? ''));
            if ($billingUuid === '') {
                continue;
            }
            if ($checkout === '') {
                throw new \RuntimeException('Resposta inválida da API (lote: checkout_url ausente para cobrança #'.$chargeId.').');
            }
            $charge = $byChargeId[$chargeId];
            $resolvedCheckoutUrl = $this->resolveCheckoutUrl(
                $checkout,
                $billingUuid,
                (string) ($charge->clientbase_checkout_url ?? '')
            );

            $charge->forceFill([
                'clientbase_product_link_uuid' => $billingUuid,
                'clientbase_checkout_url' => $resolvedCheckoutUrl,
            ])->save();
            $linked++;
        }

        return [
            'sent' => count($items),
            'linked' => $linked,
            'message' => is_string($json['message'] ?? null) ? (string) $json['message'] : null,
        ];
    }

    /**
     * Remove cobrança na ClientBase (product link e/ou billing) antes de apagar o registo local.
     *
     * @see https://api.clientbase.com.br/doc#tag/Product-Links
     * @see https://api.clientbase.com.br/doc#tag/Billings
     */
    public function deleteChargeRemoteRecords(User $merchant, Charge $charge): void
    {
        if ((int) $charge->user_id !== (int) $merchant->id) {
            return;
        }

        if (! filter_var(config('services.clientbase.charges_delete_on_destroy', true), FILTER_VALIDATE_BOOL)) {
            return;
        }

        if (! $merchant->canSyncChargesToClientBase()) {
            return;
        }

        if ($this->getUserApiToken($merchant) === null) {
            return;
        }

        $uuid = trim((string) ($charge->clientbase_product_link_uuid ?? ''));
        if ($uuid === '') {
            return;
        }

        if ($this->shouldCancelBillingBeforeDelete($charge, $uuid)) {
            $this->cancelBillingWithReason($merchant, $uuid, $charge);

            return;
        }

        $strategy = strtolower(trim((string) config('services.clientbase.charges_delete_strategy', 'billings')));
        if (! in_array($strategy, ['try_both', 'product_links', 'billings'], true)) {
            $strategy = 'billings';
        }

        $plBase = trim((string) config('services.clientbase.product_links_path', '/v3/product_links'));
        $blBase = trim((string) config('services.clientbase.billings_delete_path', '/v1/billings'));

        $plPath = $plBase !== '' ? (str_starts_with($plBase, '/') ? $plBase : '/'.$plBase) : '';
        $plPath = $plPath !== '' ? rtrim($plPath, '/').'/'.rawurlencode($uuid) : '';

        $blPath = $blBase !== '' ? (str_starts_with($blBase, '/') ? $blBase : '/'.$blBase) : '';
        $blPath = $blPath !== '' ? rtrim($blPath, '/').'/'.rawurlencode($uuid) : '';

        if ($strategy === 'product_links') {
            if ($plPath !== '') {
                $this->deleteUrlMasterSuccessOrMissing($merchant, $plPath);
            }

            return;
        }

        if ($strategy === 'billings') {
            if ($blPath !== '') {
                $this->deleteUrlMasterSuccessOrMissing($merchant, $blPath);
            }

            return;
        }

        if ($plPath !== '') {
            $r1 = $this->requestWithUser($merchant, 'delete', $plPath);
            if ($r1->successful()) {
                $this->assertApiSuccess($r1);

                return;
            }
            if ($r1->status() !== 404) {
                $this->assertApiSuccess($r1);
            }
        }

        if ($blPath !== '') {
            $this->deleteUrlMasterSuccessOrMissing($merchant, $blPath);
        }
    }

    private function shouldCancelBillingBeforeDelete(Charge $charge, string $uuid): bool
    {
        if ($uuid === '') {
            return false;
        }

        // Cobrança única via direct payment costuma guardar UUID de billing sem checkout URL.
        return ($charge->charge_kind ?? 'unica') === 'unica'
            && trim((string) ($charge->clientbase_checkout_url ?? '')) === '';
    }

    private function cancelBillingWithReason(User $merchant, string $billingUuid, Charge $charge): void
    {
        $template = trim((string) config('services.clientbase.billings_cancel_path_template', '/v1/billings/{uuid}/cancelar'));
        if ($template === '') {
            return;
        }

        $path = str_replace('{uuid}', rawurlencode($billingUuid), $template);
        $path = str_starts_with($path, '/') ? $path : '/'.$path;

        $reason = $this->normalizeBillingCancellationReason(
            (string) config('services.clientbase.billings_cancel_default_reason', 'erro_de_configuração')
        );

        $payload = [
            'cancellation_reason' => $reason,
            'notes' => 'Cancelada via Unnicapay (charge #'.$charge->id.')',
            'count_in_metrics' => (bool) config('services.clientbase.billings_cancel_count_in_metrics', true),
        ];

        $extra = config('services.clientbase.billings_cancel_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }
        $payload['cancellation_reason'] = $this->normalizeBillingCancellationReason((string) ($payload['cancellation_reason'] ?? ''));

        $response = $this->requestWithUser($merchant, 'post', $path, $payload);
        if ($response->status() === 404) {
            // Alguns tenants não expõem cancel endpoint; mantém fallback silencioso para fluxo de exclusão.
            return;
        }
        $this->assertApiSuccess($response);
    }

    private function normalizeBillingCancellationReason(string $raw): string
    {
        $reason = mb_strtolower(trim($raw), 'UTF-8');
        $reason = str_replace('-', '_', $reason);

        $aliases = [
            'other' => 'outros',
            'outro' => 'outros',
            'outros' => 'outros',
            'voluntary_after_use' => 'voluntário_após_uso',
            'voluntario_apos_uso' => 'voluntário_após_uso',
            'voluntário_após_uso' => 'voluntário_após_uso',
            'customer_never_paid' => 'cliente_nunca_pago',
            'cliente_nunca_pagou' => 'cliente_nunca_pago',
            'cliente_nunca_pago' => 'cliente_nunca_pago',
            'configuration_error' => 'erro_de_configuração',
            'erro_de_configuracao' => 'erro_de_configuração',
            'erro_de_configuração' => 'erro_de_configuração',
            'default' => 'erro_de_configuração',
            'non_payment' => 'não_pagamento',
            'nao_pagamento' => 'não_pagamento',
            'não_pagamento' => 'não_pagamento',
        ];

        return $aliases[$reason] ?? 'erro_de_configuração';
    }

    /**
     * Mostra detalhes da fatura na ClientBase.
     * Primário: GET /v1/billings/{uuid}
     * Legado (fallback): GET /v1/faturamento/{uuid}/fatura
     *
     * @return array<string, mixed>|null
     */
    public function fetchBillingDetailsByUuid(User $merchant, string $billingUuid): ?array
    {
        $billingUuid = trim($billingUuid);
        if ($billingUuid === '') {
            throw new \InvalidArgumentException('UUID da fatura é obrigatório.');
        }

        if ($this->getUserApiToken($merchant) === null) {
            throw new \RuntimeException('API token ClientBase não configurado para consultar fatura.');
        }

        $template = trim((string) config('services.clientbase.billings_show_path_template', '/v1/billings/{uuid}'));
        $legacyTemplate = trim((string) config('services.clientbase.billings_show_legacy_path_template', '/v1/faturamento/{uuid}/fatura'));
        if ($template === '' && $legacyTemplate === '') {
            throw new \RuntimeException('Caminho de consulta da fatura não configurado.');
        }

        $templates = array_values(array_filter([$template, $legacyTemplate], static fn ($item): bool => trim((string) $item) !== ''));
        $response = null;
        $lastIndex = count($templates) - 1;
        foreach ($templates as $index => $pathTemplate) {
            $path = str_replace('{uuid}', rawurlencode($billingUuid), (string) $pathTemplate);
            $path = str_starts_with($path, '/') ? $path : '/'.$path;
            $current = $this->requestWithUser($merchant, 'get', $path);

            // Se o endpoint novo não existir para o tenant, tenta o legado.
            if ($current->status() === 404 && $index < $lastIndex) {
                continue;
            }
            $response = $current;
            break;
        }
        if ($response === null || $response->status() === 404) {
            return null;
        }
        $this->assertApiSuccess($response);

        $json = $response->json();
        $json = is_array($json) ? $json : [];

        $record = Arr::get($json, 'record');
        if (! is_array($record)) {
            $record = $json;
        }

        return [
            'record' => $record,
            'message' => is_string($json['message'] ?? null) ? (string) $json['message'] : null,
            'body' => $json,
        ];
    }

    /**
     * Simula parcelamento de cartão de crédito.
     *
     * @param  array{
     *   amount: float,
     *   max_installments: int,
     *   max_installments_without_fee?: int|null,
     *   by_installment_module?: bool,
     *   payment_types?: list<string>
     * }  $input
     * @return array<string, mixed>
     */
    public function simulateCreditCardInstallments(array $input): array
    {
        if (ClientBaseMaster::apiToken() === null) {
            throw new \RuntimeException('JWT MASTER da integração não configurado.');
        }

        $path = trim((string) config('services.clientbase.installment_simulator_path', '/v1/simulador/parcelamento'));
        if ($path === '') {
            throw new \RuntimeException('Caminho do simulador de parcelamento não configurado.');
        }
        $path = str_starts_with($path, '/') ? $path : '/'.$path;

        $amount = max(0, (float) ($input['amount'] ?? 0));
        $maxInstallments = max(1, min(12, (int) ($input['max_installments'] ?? 1)));
        $maxWithoutFee = $input['max_installments_without_fee'] ?? null;
        $byModule = (bool) ($input['by_installment_module'] ?? false);
        $paymentTypes = is_array($input['payment_types'] ?? null) ? array_values($input['payment_types']) : [];

        $query = [
            'amount' => (float) number_format($amount, 2, '.', ''),
            'max_installments' => $maxInstallments,
            'by_installment_module' => $byModule ? 'true' : 'false',
        ];
        if (is_numeric($maxWithoutFee)) {
            $query['max_installments_without_fee'] = max(1, min($maxInstallments, (int) $maxWithoutFee));
        }
        if ($byModule && $paymentTypes !== []) {
            $query['payment_types'] = $paymentTypes;
        }

        $response = $this->requestWithUser($merchant, 'get', $this->appendQueryToPath($path, $query));
        $this->assertApiSuccess($response);
        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    /**
     * Atualiza dados de uma fatura na ClientBase (PATCH /v3/billings/{uuid}).
     */
    public function updateBillingOnClientBase(User $merchant, Charge $charge): void
    {
        if ((int) $charge->user_id !== (int) $merchant->id) {
            throw new \RuntimeException('Cobrança não pertence ao usuário autenticado.');
        }
        if (! $merchant->canSyncChargesToClientBase()) {
            throw new \RuntimeException('Usuário não tem permissão para sincronizar com ClientBase.');
        }
        
        $token = $this->getUserApiToken($merchant);
        if ($token === null) {
            throw new \RuntimeException('Token ClientBase não configurado. Defina nas Integrações do seu perfil.');
        }

        $billingUuid = trim((string) ($charge->clientbase_product_link_uuid ?? ''));
        if ($billingUuid === '') {
            throw new \RuntimeException('Esta cobrança não possui UUID de faturamento remoto (clientbase_product_link_uuid).');
        }

        if (! $this->shouldPatchBillingOnUpdate($charge)) {
            return;
        }

        $template = trim((string) config('services.clientbase.billings_update_path_template', '/v3/billings/{uuid}'));
        if ($template === '') {
            throw new \RuntimeException('Caminho de atualização de faturamento (billings_update_path_template) não está configurado.');
        }

        $path = str_replace('{uuid}', rawurlencode($billingUuid), $template);
        $path = str_starts_with($path, '/') ? $path : '/'.$path;

        $charge->loadMissing('client');
        $client = $charge->client;
        if ($client === null) {
            throw new \RuntimeException('Cliente não encontrado para atualizar faturamento remoto.');
        }

        $groupUuid = $merchant->resolvedClientBaseCustomerGroupUuid();
        $customerUuid = $this->ensureCustomerUuid($merchant, $client, $groupUuid);

        $description = trim((string) ($charge->billing_description ?: $charge->description ?: $charge->category ?: 'Cobrança Unnicapay #'.$charge->id));
        $dueDate = $charge->due_date?->format('Y-m-d') ?: now()->format('Y-m-d');

        $payload = [
            'customer_uuid' => $customerUuid,
            'amount_billed' => round((float) $charge->amount, 2),
            'description' => Str::limit($description, 500),
            'due_date' => $dueDate,
            'competence_date' => $dueDate,
            'metadata' => [
                'source' => 'unnicapay',
                'unnicapay_charge_id' => (string) $charge->id,
                'unnicapay_user_id' => (string) $merchant->id,
            ],
        ];

        $extra = config('services.clientbase.billings_update_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        $response = $this->requestWithUser($merchant, 'patch', $path, $payload);
        if ($response->status() === 404) {
            return;
        }
        $this->assertApiSuccess($response);
    }

    /**
     * Marca uma fatura remota como visualizada (POST /v1/billings/{uuid}/visualizado).
     */
    public function markBillingAsViewed(User $merchant, Charge $charge): void
    {
        if ((int) $charge->user_id !== (int) $merchant->id) {
            return;
        }
        if (! $merchant->canSyncChargesToClientBase()) {
            return;
        }
        
        $token = $this->getUserApiToken($merchant);
        if ($token === null) {
            return;
        }

        $billingUuid = trim((string) ($charge->clientbase_product_link_uuid ?? ''));
        if ($billingUuid === '') {
            throw new \RuntimeException('Esta cobrança não possui UUID de faturamento remoto.');
        }

        $template = trim((string) config('services.clientbase.billings_mark_viewed_path_template', '/v1/billings/{uuid}/visualizado'));
        if ($template === '') {
            return;
        }

        $path = str_replace('{uuid}', rawurlencode($billingUuid), $template);
        $path = str_starts_with($path, '/') ? $path : '/'.$path;

        $response = $this->requestWithUser($merchant, 'post', $path, []);
        if ($response->status() === 404) {
            throw new \RuntimeException('Fatura não encontrada na integração (404).');
        }
        $this->assertApiSuccess($response);
    }

    private function shouldPatchBillingOnUpdate(Charge $charge): bool
    {
        $kind = trim((string) ($charge->charge_kind ?? 'unica'));

        return $kind === 'unica';
    }

    /**
     * Marca liquidação na ClientBase quando o comerciante define a cobrança como «Pago» no Unnicapay.
     * Caminhos configuráveis (POST), ex.: `/v1/faturamento/{uuid}/pagamento` ou product_links.
     */
    public function markChargePaidOnClientBase(User $merchant, Charge $charge, array $manualPayload = []): void
    {
        if ((int) $charge->user_id !== (int) $merchant->id) {
            throw new \RuntimeException('Cobrança não pertence ao usuário autenticado.');
        }

        if ($charge->status !== Charge::STATUS_PAGO) {
            throw new \RuntimeException('Cobrança não está marcada como paga localmente.');
        }

        if (! filter_var(config('services.clientbase.charges_manual_mark_paid_sync', true), FILTER_VALIDATE_BOOL)) {
            throw new \RuntimeException('Sincronização de pagamento manual com ClientBase está desabilitada nas configurações.');
        }

        if (! $merchant->canSyncChargesToClientBase()) {
            throw new \RuntimeException('Usuário não tem permissão para sincronizar com ClientBase.');
        }

        $token = $this->getUserApiToken($merchant);
        if ($token === null) {
            throw new \RuntimeException('Token ClientBase não configurado. Defina nas Integrações do seu perfil.');
        }

        $linkUuid = trim((string) ($charge->clientbase_product_link_uuid ?? ''));
        if ($linkUuid === '') {
            throw new \RuntimeException('Esta cobrança não possui UUID de faturamento remoto (clientbase_product_link_uuid).');
        }

        $paid = $charge->paid_at;
        $dateStr = $paid !== null ? $paid->format('Y-m-d') : now()->format('Y-m-d');

        $amountPaid = round((float) $charge->amount, 2);
        if (is_numeric($manualPayload['amount_paid'] ?? null)) {
            $amountPaid = round((float) $manualPayload['amount_paid'], 2);
        }
        $datePaid = $dateStr;
        if (is_string($manualPayload['date_paid'] ?? null) && trim((string) $manualPayload['date_paid']) !== '') {
            $datePaid = trim((string) $manualPayload['date_paid']);
        }
        $directType = $this->mapChargePaymentMethodToDirectPayDirectType((string) $charge->payment_method);
        if (is_string($manualPayload['direct_type'] ?? null) && trim((string) $manualPayload['direct_type']) !== '') {
            $directType = trim((string) $manualPayload['direct_type']);
        }

        $billingTpl = trim((string) config('services.clientbase.billings_manual_mark_paid_path', ''));
        if ($billingTpl === '') {
            throw new \RuntimeException('Caminho de liquidação manual (billings) não configurado.');
        }

        $path = $this->resolveChargeManualPathTemplate($billingTpl, $charge);
        if ($this->manualPathHasUnresolvedPlaceholders($path)) {
            throw new \RuntimeException('Caminho de liquidação manual na API contém placeholders não substituídos.');
        }

        $payload = $this->buildManualMarkPaidPayload($path, $charge, $amountPaid, $datePaid, $directType, $manualPayload);

        $extra = config('services.clientbase.billings_manual_mark_paid_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        $response = $this->requestWithUser($merchant, 'post', $path, $payload);

        if ($response->status() === 404) {
            $legacyTpl = trim((string) config('services.clientbase.billings_manual_mark_paid_legacy_path', ''));
            if ($legacyTpl !== '' && $billingTpl !== $legacyTpl) {
                $legacyPath = $this->resolveChargeManualPathTemplate($legacyTpl, $charge);
                if (! $this->manualPathHasUnresolvedPlaceholders($legacyPath)) {
                    $legacyPayload = [
                        'amount_paid' => $amountPaid,
                        'date_paid' => $datePaid,
                        'direct_type' => $directType,
                        'comment' => trim((string) ($manualPayload['comment'] ?? '')) !== ''
                            ? trim((string) $manualPayload['comment'])
                            : 'Baixa manual via Unnicapay (charge #'.$charge->id.')',
                    ];
                    if (is_array($extra) && $extra !== []) {
                        $legacyPayload = array_replace_recursive($legacyPayload, $extra);
                    }
                    $response = $this->requestWithUser($merchant, 'post', $legacyPath, $legacyPayload);
                }
            }
        }

        if ($response->successful()) {
            $this->assertApiSuccess($response);

            return;
        }
        if ($response->status() === 404) {
            throw new \RuntimeException('Fatura não encontrada na integração (404).');
        }
        $this->assertApiSuccess($response);
    }

    /**
     * Corpo do POST de baixa manual: formato Billings v1 (receive_in_cash) ou legado (faturamento/.../pagamento).
     *
     * @param  array<string, mixed>  $manualPayload
     * @return array<string, mixed>
     */
    private function buildManualMarkPaidPayload(string $path, Charge $charge, float $amountPaid, string $datePaid, string $directType, array $manualPayload): array
    {
        $p = strtolower($path);

        if (str_contains($p, 'receive_in_cash')) {
            $body = [
                'value' => $amountPaid,
                'payment_date' => $datePaid,
                'direct_type' => $directType,
            ];
            $comment = array_key_exists('comment', $manualPayload) && $manualPayload['comment'] !== null
                ? trim((string) $manualPayload['comment'])
                : '';
            if ($comment !== '') {
                $body['comment'] = $comment;
            }

            return $body;
        }

        return [
            'amount_paid' => $amountPaid,
            'date_paid' => $datePaid,
            'direct_type' => $directType,
            'comment' => array_key_exists('comment', $manualPayload) && $manualPayload['comment'] !== null && trim((string) $manualPayload['comment']) !== ''
                ? trim((string) $manualPayload['comment'])
                : 'Baixa manual via Unnicapay (charge #'.$charge->id.')',
        ];
    }

    private function resolveChargeManualPathTemplate(string $template, Charge $charge): string
    {
        $billingUuid = trim((string) ($charge->clientbase_product_link_uuid ?? ''));
        $paymentUuid = trim((string) ($charge->clientbase_payment_uuid ?? ''));

        $path = str_replace(
            ['{billing_uuid}', '{link_uuid}', '{payment_uuid}', '{uuid}'],
            [$billingUuid, $billingUuid, $paymentUuid !== '' ? $paymentUuid : $billingUuid, $billingUuid],
            $template
        );

        return str_starts_with($path, '/') ? $path : '/'.$path;
    }

    private function manualPathHasUnresolvedPlaceholders(string $path): bool
    {
        return str_contains($path, '{billing_uuid}')
            || str_contains($path, '{link_uuid}')
            || str_contains($path, '{payment_uuid}')
            || str_contains($path, '{uuid}');
    }

    private function deleteUrlMasterSuccessOrMissing(User $merchant, string $path): void
    {
        $path = str_starts_with($path, '/') ? $path : '/'.$path;
        $response = $this->requestWithUser($merchant, 'delete', $path);
        if ($response->status() === 404) {
            return;
        }
        $this->assertApiSuccess($response);
    }

    private function mapChargePaymentMethodToDirectPayDirectType(string $method): string
    {
        $m = strtoupper(trim($method));

        return match (true) {
            $m === 'PIX' => 'pix',
            $m === 'BOLETO' => 'boleto',
            str_contains($m, 'CART') => 'cartao_de_credito',
            $m === 'TED' => 'transferencia',
            default => 'outro',
        };
    }

    /**
     * Evita payload inválido para cobrança direta.
     *
     * @param  array<string, mixed>  $payload
     */
    private function assertDirectPayPayloadIsValid(array $payload): void
    {
        if (! array_key_exists('amount_billed', $payload) || ! array_key_exists('amount_paid', $payload)) {
            throw new \RuntimeException(
                'Corpo da cobrança direta sem campos de montante (amount_billed/amount_paid).'
            );
        }

        foreach (['amount_billed', 'amount_paid'] as $field) {
            $v = $payload[$field];
            if (is_array($v) || is_object($v) || $v === '' || $v === null || ! is_numeric((string) $v)) {
                throw new \RuntimeException("Campo «{$field}» inválido no corpo da cobrança direta.");
            }
            if ((float) $v <= 0) {
                throw new \RuntimeException("Campo «{$field}» deve ser maior que zero.");
            }
        }

        $directType = (string) ($payload['direct_type'] ?? '');
        if ($directType === '') {
            throw new \RuntimeException(
                'Campo «direct_type» obrigatório no corpo da cobrança direta.'
            );
        }
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array{billing_uuid: string, payment_uuid: string, checkout_url: string}
     */
    private function extractDirectPayBillingFromResponse(array $json): array
    {
        $record = Arr::get($json, 'record');
        if (! is_array($record)) {
            $alt = Arr::get($json, 'billing');
            $record = is_array($alt) ? $alt : [];
        }

        $payment = Arr::get($record, 'payment');
        $payment = is_array($payment) ? $payment : [];

        $billingUuid = $this->firstNonEmptyApiString([
            Arr::get($record, 'uuid'),
            Arr::get($record, 'id'),
            Arr::get($json, 'billing.uuid'),
        ]);

        $paymentUuid = $this->firstNonEmptyApiString([
            Arr::get($record, 'payment_uuid'),
            Arr::get($payment, 'uuid'),
            Arr::get($payment, 'id'),
            Arr::get($json, 'payment.uuid'),
        ]);

        $checkoutUrl = $this->firstNonEmptyApiString([
            Arr::get($record, 'invoice_url'),
            Arr::get($record, 'bank_slip_url'),
            Arr::get($record, 'invoiceUrl'),
            Arr::get($record, 'bankSlipUrl'),
            Arr::get($record, 'link'),
            Arr::get($record, 'url'),
        ]);

        return [
            'billing_uuid' => $billingUuid,
            'payment_uuid' => $paymentUuid,
            'checkout_url' => $checkoutUrl,
        ];
    }

    /**
     * @param  list<mixed>  $candidates
     */
    private function firstNonEmptyApiString(array $candidates): string
    {
        foreach ($candidates as $v) {
            if (is_string($v) && trim($v) !== '') {
                return trim($v);
            }
        }

        return '';
    }

    private function resolveCheckoutUrl(string $checkoutUrl, string $billingUuid, string $currentCheckoutUrl): string
    {
        $checkoutUrl = trim($checkoutUrl);
        if ($checkoutUrl !== '') {
            return $checkoutUrl;
        }
        throw new \RuntimeException('Resposta inválida da API (checkout_url ausente).');
    }

    private function assertApiSuccess(Response $response): void
    {
        if (! $response->successful()) {
            $snippet = Str::limit($response->body(), 500);

            throw new \RuntimeException('API de pagamentos (HTTP '.$response->status().'): '.$snippet);
        }

        if ($response->json('error') === true) {
            $msg = $response->json('message');
            $msg = is_string($msg) ? $msg : 'Erro retornado pela API.';

            throw new \RuntimeException('Pagamentos: '.$msg);
        }
    }

    /**
     * Obtém o token ClientBase do usuário. Cada usuário deve ter seu próprio token.
     * Valida que o token existe e não está vazio.
     */
    private function getUserApiToken(User $user): ?string
    {
        $token = trim((string) ($user->clientbase_api_token ?? ''));
        return $token !== '' ? $token : null;
    }
}
