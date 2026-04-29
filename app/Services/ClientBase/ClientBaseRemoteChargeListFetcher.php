<?php

declare(strict_types=1);

namespace App\Services\ClientBase;

use App\Models\Charge;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Lista parcelamentos, carnês ou cobranças (Billings) na ClientBase (GET + JWT MASTER).
 *
 * @see https://api.clientbase.com.br/doc#tag/Billings
 */
final class ClientBaseRemoteChargeListFetcher
{
    public const KIND_INSTALLMENTS = 'installments';

    public const KIND_CARNES = 'carnes';

    /** Listagem da página /cobrancas (GET Billings). */
    public const KIND_COBRANCAS = 'cobrancas';

    /**
     * @return array{
     *   rows: list<\stdClass>,
     *   error: ?string,
     *   warning: ?string,
     *   statistics: array<string, mixed>,
     *   meta: array<string, mixed>
     * }
     */
    public function fetch(User $merchant, string $kind): array
    {
        // Listagem remota precisa do token ClientBase do usuário (não usa Master)
        if (trim((string) ($merchant->clientbase_api_token ?? '')) === '') {
            return [
                'rows' => [],
                'error' => null,
                'warning' => 'Configure seu token JWT ClientBase nas Integrações do seu perfil.',
                'statistics' => [],
                'meta' => [],
            ];
        }

        [$pathKey, $queryKey] = match ($kind) {
            self::KIND_CARNES => ['remote_carnes_path', 'remote_carnes_query_extra'],
            self::KIND_COBRANCAS => ['billings_list_path', 'billings_list_query_extra'],
            default => ['remote_installments_path', 'remote_installments_query_extra'],
        };

        $rawPath = trim((string) config('services.clientbase.'.$pathKey, ''));
        if ($rawPath === '') {
            $hint = $kind === self::KIND_COBRANCAS
                ? 'Defina CLIENTBASE_BILLINGS_LIST_PATH no .env (ex.: /v1/faturamento) conforme a documentação Billings.'
                : 'Defina no .env o caminho da API (parcelamento/carnês) conforme a documentação ClientBase.';

            return [
                'rows' => [],
                'error' => null,
                'warning' => $hint,
                'statistics' => [],
                'meta' => [],
            ];
        }

        $path = str_starts_with($rawPath, '/') ? $rawPath : '/'.$rawPath;

        $customerUuid = $this->resolveCustomerUuid($merchant);
        $path = str_replace('{customer_uuid}', $customerUuid !== null ? rawurlencode($customerUuid) : '', $path);

        if (str_contains($rawPath, '{customer_uuid}') && $customerUuid === null) {
            return [
                'rows' => [],
                'error' => null,
                'warning' => 'O URL da API usa {customer_uuid}: associe o contacto ClientBase ao utilizador (perfil / integrações) ou ajuste o caminho no .env.',
                'statistics' => [],
                'meta' => [],
            ];
        }

        $baseQuery = is_array(config('services.clientbase.'.$queryKey)) ? config('services.clientbase.'.$queryKey) : [];
        $attachMerchantCustomer = match ($kind) {
            self::KIND_COBRANCAS => filter_var(
                config('services.clientbase.billings_list_attach_merchant_customer_uuid', false),
                FILTER_VALIDATE_BOOL
            ),
            default => true,
        };
        $query = $baseQuery;
        if ($attachMerchantCustomer && $customerUuid !== null) {
            $query['customer_uuid'] = $customerUuid;
        }
        $query = array_filter($query, static fn ($v) => $v !== null && $v !== '');

        $token = trim((string) ($merchant->clientbase_api_token ?? ''));
        if ($token === '') {
            return ['rows' => [], 'error' => 'Token ClientBase não configurado para este usuário.', 'warning' => null, 'statistics' => [], 'meta' => []];
        }

        $base = rtrim((string) config('services.clientbase.base_url'), '/');
        $url = $base.$path;
        $timeout = (int) config('services.clientbase.timeout', 45);

        $list = [];
        $statistics = [];
        $meta = [];
        if ($kind === self::KIND_COBRANCAS) {
            // Endpoint `/v1/faturamento` é paginado por `page/per`.
            $query['page'] = max(1, (int) ($query['page'] ?? 1));
            $query['per'] = max(1, min(200, (int) ($query['per'] ?? 100)));

            $maxPages = 50;
            $seenPages = [];
            for ($i = 0; $i < $maxPages; $i++) {
                $page = (int) $query['page'];
                if (isset($seenPages[$page])) {
                    break;
                }
                $seenPages[$page] = true;

                $result = $this->requestListPage($url, $query, $token, $timeout);
                if ($result['error'] !== null) {
                    return ['rows' => [], 'error' => $result['error'], 'warning' => null, 'statistics' => [], 'meta' => []];
                }

                $json = $result['json'];
                if (! is_array($json)) {
                    break;
                }
                if ($statistics === []) {
                    $statistics = $this->extractStatistics($json);
                }
                $meta = $this->extractMeta($json);
                $list = array_merge($list, $this->extractList($json));

                $nextPage = $this->extractNextPage($json);
                if ($nextPage === null || $nextPage <= 0 || isset($seenPages[$nextPage])) {
                    break;
                }
                $query['page'] = $nextPage;
            }
        } else {
            $result = $this->requestListPage($url, $query, $token, $timeout);
            if ($result['error'] !== null) {
                return ['rows' => [], 'error' => $result['error'], 'warning' => null, 'statistics' => [], 'meta' => []];
            }
            $json = $result['json'];
            $json = is_array($json) ? $json : [];
            $statistics = $this->extractStatistics($json);
            $meta = $this->extractMeta($json);
            $list = $this->extractList($json);
        }

        $rows = [];
        foreach ($list as $idx => $item) {
            if (! is_array($item)) {
                continue;
            }
            $rows[] = $this->mapToDisplayRow($item, $kind, (int) $idx);
        }

        return ['rows' => $rows, 'error' => null, 'warning' => null, 'statistics' => $statistics, 'meta' => $meta];
    }

    /**
     * @param  array<string, scalar|array|null>  $query
     * @return array{json: ?array<string,mixed>, error: ?string}
     */
    private function requestListPage(string $url, array $query, string $token, int $timeout): array
    {
        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->withToken($token)
                ->get($url, $query);
        } catch (\Throwable $e) {
            report($e);

            return ['json' => null, 'error' => 'Falha de rede ao contactar a API: '.$e->getMessage()];
        }

        if (! $response->successful()) {
            return [
                'json' => null,
                'error' => 'API (HTTP '.$response->status().'): '.Str::limit((string) $response->body(), 400),
            ];
        }

        $json = $response->json();
        $json = is_array($json) ? $json : [];

        if (($json['error'] ?? false) === true) {
            $msg = $json['message'] ?? 'Erro retornado pela API.';

            return ['json' => null, 'error' => is_string($msg) ? $msg : 'Erro retornado pela API.'];
        }

        return ['json' => $json, 'error' => null];
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function extractNextPage(array $json): ?int
    {
        $next = Arr::get($json, 'meta.next_page');
        if ($next === null || $next === '') {
            return null;
        }
        if (is_numeric($next)) {
            return (int) $next;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>
     */
    private function extractStatistics(array $json): array
    {
        $stats = Arr::get($json, 'statistics');

        return is_array($stats) ? $stats : [];
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>
     */
    private function extractMeta(array $json): array
    {
        $meta = Arr::get($json, 'meta');

        return is_array($meta) ? $meta : [];
    }

    private function resolveCustomerUuid(User $merchant): ?string
    {
        $u = trim((string) ($merchant->clientbase_customer_uuid ?? ''));
        if ($u !== '') {
            return $u;
        }

        $merchant->loadMissing('clientbaseAccount');
        $a = trim((string) ($merchant->clientbaseAccount?->customer_uuid ?? ''));

        return $a !== '' ? $a : null;
    }

    /**
     * @param  array<string, mixed>  $json
     * @return list<array<string, mixed>>
     */
    private function extractList(array $json): array
    {
        foreach (['billings', 'records', 'data', 'items', 'installments', 'carnes', 'payment_installments', 'parcelamentos'] as $key) {
            if (! isset($json[$key])) {
                continue;
            }
            $v = $json[$key];
            if (is_array($v) && $this->isList($v)) {
                /** @var list<array<string, mixed>> $v */
                return $v;
            }
            if (is_array($v) && ($v !== [])) {
                /** @var array<string, mixed> $v */
                return [$v];
            }
        }

        if (isset($json['record']) && is_array($json['record'])) {
            $r = $json['record'];
            if ($this->isList($r)) {
                /** @var list<array<string, mixed>> $r */
                return $r;
            }

            return [$r];
        }

        return [];
    }

    /**
     * @param  array<int|string, mixed>  $arr
     */
    private function isList(array $arr): bool
    {
        if ($arr === []) {
            return true;
        }

        return array_keys($arr) === range(0, count($arr) - 1);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function mapToDisplayRow(array $item, string $kind, int $index): \stdClass
    {
        $uuid = $this->firstString($item, ['uuid', 'id', 'external_id', 'public_id', 'installment_id', 'billing_id']);
        $displayId = $uuid !== ''
            ? strtoupper(substr(str_replace('-', '', $uuid), 0, 8))
            : str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);

        $name = $this->firstString($item, [
            'customer_name', 'payer_name', 'name', 'title', 'description', 'debtor_name',
            'billing_description', 'invoice_number', 'identification_field',
            'customer.name', 'payer.name',
        ]);
        if ($name === '') {
            $nested = Arr::get($item, 'customer');
            if (is_array($nested)) {
                $name = $this->firstString($nested, ['name', 'full_name', 'company_name']);
            }
        }
        if ($name === '') {
            $nested = Arr::get($item, 'payer');
            if (is_array($nested)) {
                $name = $this->firstString($nested, ['name', 'full_name']);
            }
        }

        $amount = $this->firstFloat($item, [
            'value', 'amount', 'total', 'total_value', 'invoice_value', 'installment_value',
            'parcel_value', 'price', 'gross_value', 'net_value', 'netValue',
            'nominal_value', 'nominalValue', 'value_total', 'amount_billed', 'amount_paid',
        ]);

        $issuedYmd = $this->firstDateYmd($item, [
            'created_at', 'dateCreated', 'issue_date', 'issued_at', 'start_date', 'emission_date',
        ]);
        $dueYmd = $this->firstDateYmd($item, [
            'due_date', 'dueDate', 'expiration_date', 'expires_at', 'maturity_date', 'data_vencimento',
            'schedule_date', 'scheduleDate',
        ]);
        $paidYmd = $this->firstDateYmd($item, [
            'paid_at', 'payment_date', 'paymentDate', 'client_payment_date', 'clientPaymentDate',
            'confirmed_at', 'credit_date', 'creditDate', 'liquidation_date', 'data_pagamento',
        ]);

        $rawStatus = $this->firstString($item, ['status', 'state', 'payment_status', 'billing_status', 'situation']);

        $status = $this->normalizeStatus($rawStatus, $paidYmd, $dueYmd);

        $paymentMethod = $this->firstString($item, [
            'payment_method', 'billing_type', 'billingType', 'payment_type', 'paymentType',
            'forma_pagamento', 'method',
        ]);
        if ($paymentMethod === '') {
            $paymentMethod = '—';
        }

        $checkout = $this->firstString($item, [
            'link', 'url', 'checkout_url', 'invoice_url', 'bank_slip_url', 'bankSlipUrl',
            'pix_qr_code_url', 'pixQrCodeUrl', 'payment_link', 'invoiceUrl',
        ]);

        $paymentUuid = $this->firstString($item, [
            'payment_uuid', 'paymentUuid', 'payment_id', 'paymentId', 'charge_id', 'chargeId', 'billing_id',
        ]);

        $instCur = $this->firstPositiveInt($item, [
            'installment_number', 'installmentNumber', 'parcel_number', 'parcela_atual', 'current_installment', 'parcel',
        ]);
        $instTot = $this->firstPositiveInt($item, [
            'total_installments', 'totalInstallments', 'installments_count', 'installmentsCount', 'parcelas_total',
            'total_parcelas', 'parcelas', 'installment_total',
        ]);
        $parcelaLabel = ($instCur > 0 && $instTot > 0) ? $instCur.'/'.$instTot : null;

        $issuedAt = $this->parseCarbon($issuedYmd) ?? Carbon::today();
        $dueDate = $this->parseCarbon($dueYmd) ?? Carbon::today();
        $paidAt = $this->parseCarbon($paidYmd);

        $isDelinquent = $status === Charge::STATUS_VENCIDO
            || ($status === Charge::STATUS_PENDENTE && $dueDate->copy()->startOfDay()->lt(now()->startOfDay()));

        $category = match ($kind) {
            self::KIND_CARNES => 'Carnê',
            self::KIND_COBRANCAS => 'Cobrança',
            default => 'Parcelamento',
        };

        $o = new \stdClass();
        $o->id = $uuid !== '' ? $uuid : 'remote-'.$index;
        $o->uuid = $uuid;
        $o->title = $this->firstString($item, ['title', 'description', 'billing_description']);
        $o->description = $this->firstString($item, ['description', 'message', 'billing_description']);
        $o->open_count = $this->firstPositiveInt($item, ['open_count', 'views', 'access_count']);
        $o->charge_type = $this->firstString($item, ['charge_type', 'type']);
        $o->payment_type = $this->firstString($item, ['payment_type', 'payment_methods']);
        $o->interest_policy = $this->firstString($item, ['interest_policy']) ?: 'no_interest';
        $o->discount_policy = $this->firstString($item, ['discount_policy']) ?: 'no_discount';
        $o->first_amount = $this->firstFloat($item, ['first_amount']);
        $o->send_customer_welcome = (bool) Arr::get($item, 'send_customer_welcome', false);
        $o->billing_description = $this->firstString($item, ['billing_description']);
        $o->message = $this->firstString($item, ['message']);
        $o->custom_output_url = $this->firstString($item, ['custom_output_url']);
        $o->quantity = $this->firstPositiveInt($item, ['quantity']) ?: 1;
        $o->enable_customer_select_quantity = (bool) Arr::get($item, 'enable_customer_select_quantity', false);
        $o->quantity_default = $this->firstPositiveInt($item, ['quantity_default']) ?: 1;
        $o->tags = $this->firstString($item, ['tags']);
        $o->subdomain = $this->firstString($item, ['subdomain']);
        $o->cupom = $this->firstString($item, ['cupom']);
        $o->bonus_policy = $this->firstString($item, ['bonus_policy']) ?: 'no_bonus';
        $o->nfse_policy = $this->firstString($item, ['nfse_policy']) ?: 'no_nfse';
        $o->limit_days_for_payment = $this->firstPositiveInt($item, ['limit_days_for_payment']);
        $o->due_day = $this->firstPositiveInt($item, ['due_day']);
        $o->due_type = $this->firstString($item, ['due_type']);
        $o->prorated_charge = (bool) Arr::get($item, 'prorated_charge', false);
        $o->frequency = $this->firstString($item, ['frequency', 'period']);
        $o->total_cycles = $this->firstPositiveInt($item, ['total_cycles', 'cycles']);
        $o->created_at = $issuedYmd;

        $customer = Arr::get($item, 'customer');
        if (is_array($customer)) {
            $o->customer = true;
            $o->email = $this->firstString($customer, ['email']);
            $o->document = $this->firstString($customer, ['document', 'cpf', 'cnpj']);
        } else {
            $o->customer = false;
            $o->email = '';
            $o->document = '';
        }

        $o->display_code = $displayId;
        $o->client_id = 0;
        $o->client = (object) ['name' => $name !== '' ? $name : '—'];
        $o->amount = $amount;
        $o->status = $status;
        $o->category = $category;
        $o->issued_at = $issuedAt;
        $o->due_date = $dueDate;
        $o->paid_at = $paidAt;
        $o->payment_method = $paymentMethod;
        $o->charge_kind = match ($kind) {
            self::KIND_CARNES => 'carne',
            self::KIND_COBRANCAS => 'unica',
            default => 'parcelamento',
        };
        $o->recurrence_frequency = null;
        $o->recurrence_total_cycles = null;
        $o->clientbase_checkout_url = $checkout;
        $o->clientbase_payment_uuid = $paymentUuid;
        $o->is_remote = true;
        $o->installment_current = $instCur > 0 ? $instCur : null;
        $o->installment_total = $instTot > 0 ? $instTot : null;
        $o->parcela_label = $parcelaLabel;

        $o->is_delinquent = $isDelinquent;

        return $o;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<string>  $keys
     */
    private function firstPositiveInt(array $item, array $keys): int
    {
        foreach ($keys as $k) {
            $v = Arr::get($item, $k);
            if ($v === null || $v === '') {
                continue;
            }
            if (is_numeric($v)) {
                return max(0, (int) $v);
            }
        }

        return 0;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<string>  $keys
     */
    private function firstString(array $item, array $keys): string
    {
        foreach ($keys as $k) {
            $v = Arr::get($item, $k);
            if (is_string($v) && trim($v) !== '') {
                return trim($v);
            }
            if (is_numeric($v)) {
                return trim((string) $v);
            }
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<string>  $keys
     */
    private function firstFloat(array $item, array $keys): float
    {
        foreach ($keys as $k) {
            $v = Arr::get($item, $k);
            if ($v === null || $v === '') {
                continue;
            }
            if (is_numeric($v)) {
                return round((float) $v, 2);
            }
        }

        return 0.0;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<string>  $keys
     */
    private function firstDateYmd(array $item, array $keys): ?string
    {
        foreach ($keys as $k) {
            $v = Arr::get($item, $k);
            if ($v === null || $v === '') {
                continue;
            }
            if ($v instanceof Carbon) {
                return $v->toDateString();
            }
            if (is_string($v)) {
                try {
                    return Carbon::parse($v)->toDateString();
                } catch (\Throwable) {
                    continue;
                }
            }
        }

        return null;
    }

    private function parseCarbon(?string $ymd): ?Carbon
    {
        if ($ymd === null || $ymd === '') {
            return null;
        }
        try {
            return Carbon::parse($ymd)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeStatus(string $raw, ?string $paidYmd, ?string $dueYmd): string
    {
        if ($paidYmd !== null && $paidYmd !== '') {
            return Charge::STATUS_PAGO;
        }

        $s = mb_strtolower($raw);
        if ($s !== '' && (str_contains($s, 'paid') || str_contains($s, 'pago') || str_contains($s, 'receb') || str_contains($s, 'confirm') || str_contains($s, 'liquid'))) {
            return Charge::STATUS_PAGO;
        }
        if ($s !== '' && (str_contains($s, 'venc') || str_contains($s, 'overdue') || str_contains($s, 'late'))) {
            return Charge::STATUS_VENCIDO;
        }

        if ($dueYmd !== null) {
            try {
                if (Carbon::parse($dueYmd)->startOfDay()->lt(now()->startOfDay())) {
                    return Charge::STATUS_VENCIDO;
                }
            } catch (\Throwable) {
                // ignore
            }
        }

        return Charge::STATUS_PENDENTE;
    }
}
