<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Charge;
use App\Models\Client;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * Cria cobrança de teste e sincroniza com a ClientBase (direct_pay), repetindo com
 * value_unit (reais / reais_string / centavos) e, em último caso, aplicando o primeiro POST probe bem-sucedido.
 */
final class ClientBaseDebugChargeCommand extends Command
{
    protected $signature = 'clientbase:debug-cobranca
        {--user= : ID do comerciante (obrigatório se houver vários elegíveis)}
        {--client= : ID do cliente CRM (obrigatório se o comerciante tiver vários)}
        {--amount=10.50 : Valor em reais (ex.: 10.50 ou 99,90)}
        {--billing-type=PIX : PIX ou BOLETO nos probes HTTP}
        {--keep : Não apagar a cobrança criada no fim}
        {--skip-probe : Não testar POSTs alternativos após falha das tentativas de sync}
        {--skip-reflection : Não mostrar valor calculado via ClientBaseService (reflexão)}
        {--single-attempt : Apenas uma tentativa de sync (sem ciclo de value_unit nem aplicação de probe)}';

    protected $description = 'Cria cobrança única + sync ClientBase; repete com vários formatos de valor até conseguir ou esgotar hipóteses.';

    public function handle(ClientBaseService $clientBase): int
    {
        $user = $this->resolveMerchant();
        if ($user === null) {
            return self::FAILURE;
        }

        $token = trim((string) ($user->clientbase_api_token ?? ''));
        if ($token === '') {
            $this->error('Nenhum token ClientBase configurado para este usuário. Defina nas Integrações do seu perfil.');

            return self::FAILURE;
        }
        $this->line('Token ClientBase: OK (primeiros 12 caracteres): '.substr($token, 0, 12).'…');

        if (! $user->canSyncChargesToClientBase()) {
            $this->error('O utilizador #'.$user->id.' não pode sincronizar cobranças (perfil / documentação / meios de pagamento).');

            return self::FAILURE;
        }

        if (! filter_var(config('services.clientbase.billings_direct_pay_enabled', true), FILTER_VALIDATE_BOOL)
            || trim((string) config('services.clientbase.billings_direct_pay_path', '')) === '') {
            $this->error('direct_pay desligado ou sem path (CLIENTBASE_BILLINGS_DIRECT_PAY_ENABLED / CLIENTBASE_BILLINGS_DIRECT_PAY_PATH).');

            return self::FAILURE;
        }

        $client = $this->resolveClient($user);
        if ($client === null) {
            return self::FAILURE;
        }

        $amountRaw = (string) $this->option('amount');
        $amountFloat = $this->parseAmountInput($amountRaw);
        if ($amountFloat <= 0) {
            $this->error('Montante inválido: '.$amountRaw);

            return self::FAILURE;
        }

        $this->line('Comerciante: #'.$user->id.' | Cliente CRM: #'.$client->id.' ('.$client->name.') | Valor: '.$amountFloat.' BRL');

        $this->line('');
        $this->info('--- Config relevante ---');
        $this->line('CLIENTBASE_API_URL: '.config('services.clientbase.base_url'));
        $this->line('billings_direct_pay_path: '.config('services.clientbase.billings_direct_pay_path'));
        $this->line('billings_direct_pay_enabled: '.(filter_var(config('services.clientbase.billings_direct_pay_enabled', true), FILTER_VALIDATE_BOOL) ? 'true' : 'false'));
        $this->line('billings_direct_pay_value_unit (inicial): '.config('services.clientbase.billings_direct_pay_value_unit'));
        $extra = config('services.clientbase.billings_direct_pay_payload_extra');
        $this->line('billings_direct_pay_payload_extra: '.json_encode(is_array($extra) ? $extra : [], JSON_UNESCAPED_UNICODE));

        $originalValueUnit = (string) config('services.clientbase.billings_direct_pay_value_unit', 'reais');

        $charge = $this->buildTestCharge($user, $client, $amountFloat);

        try {
            $this->line('');
            $this->info('--- Cobrança local temporária #'.$charge->id.' (kind=unica) ---');
            $this->dumpChargeAmountAttributes($charge);

            if (! $this->option('skip-reflection')) {
                $this->dumpServiceFormattedValue($clientBase, $charge);
            }

            $this->line('');
            $this->info('--- createCustomerRecordIfMissing ---');
            $clientBase->createCustomerRecordIfMissing($user, $client->fresh());
            $client->refresh();
            $this->line('client.clientbase_uuid: '.($client->clientbase_uuid ?: '(vazio)'));

            $billingType = strtoupper(trim((string) $this->option('billing-type'))) === 'BOLETO' ? 'BOLETO' : 'PIX';

            $synced = $this->runUntilChargeSynced(
                $clientBase,
                $user,
                $client,
                $charge,
                $token,
                $amountFloat,
                $billingType,
                (bool) $this->option('single-attempt'),
                (bool) $this->option('skip-probe'),
            );

            if (! $synced) {
                $this->error('Não foi possível criar/sincronizar a cobrança na ClientBase após todas as tentativas.');
                if (! $this->option('keep')) {
                    $charge->delete();
                    $this->line('Cobrança #'.$charge->id.' apagada.');
                }

                return self::FAILURE;
            }

            $charge->refresh();
            $this->line('');
            $this->info('SUCESSO final.');
            $this->line('clientbase_product_link_uuid: '.($charge->clientbase_product_link_uuid ?: '—'));
            $this->line('clientbase_checkout_url: '.($charge->clientbase_checkout_url ? 'definido' : '—'));
            $this->line('value_unit em uso no último sync bem-sucedido: '.config('services.clientbase.billings_direct_pay_value_unit'));

            if (! $this->option('keep')) {
                $charge->delete();
                $this->line('Cobrança #'.$charge->id.' apagada (--keep para manter).');
            } else {
                $this->warn('Cobrança #'.$charge->id.' mantida (--keep).');
            }

            return self::SUCCESS;
        } finally {
            config(['services.clientbase.billings_direct_pay_value_unit' => $originalValueUnit]);
        }
    }

    /**
     * @return bool true se a cobrança ficou com UUID remoto ou URL de checkout
     */
    private function runUntilChargeSynced(
        ClientBaseService $clientBase,
        User $user,
        Client $client,
        Charge $charge,
        string $token,
        float $amountFloat,
        string $billingType,
        bool $singleAttempt,
        bool $skipProbe,
    ): bool {
        $this->line('');
        $this->info('--- syncChargeToClientBaseBillings (até conseguir) ---');

        if ($singleAttempt) {
            try {
                $clientBase->syncChargeToClientBaseBillings($user, $charge->fresh(['client']));

                return $this->chargeHasRemoteFields($charge->fresh());
            } catch (\Throwable $e) {
                $this->warn('Falha: '.$e->getMessage());
            }

            if (! $skipProbe) {
                $client->refresh();
                $customerUuid = trim((string) ($client->clientbase_uuid ?? ''));
                if ($customerUuid !== '') {
                    $this->runDirectPayProbesVerbose($token, $customerUuid, $amountFloat, $billingType);
                }
            }

            return $this->chargeHasRemoteFields($charge->fresh());
        }

        $current = trim((string) config('services.clientbase.billings_direct_pay_value_unit', 'reais'));
        $units = array_values(array_unique(array_filter(array_merge(
            $current !== '' ? [$current] : [],
            ['reais', 'reais_string', 'centavos'],
        ))));

        foreach ($units as $unit) {
            config(['services.clientbase.billings_direct_pay_value_unit' => $unit]);
            $this->line('');
            $this->info('Tentativa com billings_direct_pay_value_unit = '.$unit);
            if (! $this->option('skip-reflection')) {
                $this->dumpServiceFormattedValue($clientBase, $charge->fresh(['client']));
            }
            try {
                $clientBase->syncChargeToClientBaseBillings($user, $charge->fresh(['client']));
                if ($this->chargeHasRemoteFields($charge->fresh())) {
                    $this->info('Sync OK com value_unit = '.$unit);

                    return true;
                }
                $this->warn('Sync não lançou exceção mas faltam UUID/checkout — continua a tentar.');
            } catch (\Throwable $e) {
                $this->warn('Erro: '.Str::limit($e->getMessage(), 400));
            }
        }

        if ($skipProbe) {
            return $this->chargeHasRemoteFields($charge->fresh());
        }

        $client->refresh();
        $customerUuid = trim((string) ($client->clientbase_uuid ?? ''));
        if ($customerUuid === '') {
            $this->warn('Sem customer_uuid — probes ignorados.');

            return $this->chargeHasRemoteFields($charge->fresh());
        }

        $probe = $this->runDirectPayProbesReturning($token, $customerUuid, $amountFloat, $billingType);
        if ($probe === null) {
            return $this->chargeHasRemoteFields($charge->fresh());
        }

        if (($probe['kind'] ?? '') === 'unit') {
            $unit = (string) $probe['unit'];
            config(['services.clientbase.billings_direct_pay_value_unit' => $unit]);
            $this->line('');
            $this->info('Probe indicou value_unit = '.$unit.' (label: '.($probe['label'] ?? '').') — nova tentativa de sync.');
            try {
                $clientBase->syncChargeToClientBaseBillings($user, $charge->fresh(['client']));

                return $this->chargeHasRemoteFields($charge->fresh());
            } catch (\Throwable $e) {
                $this->warn('Sync após probe falhou: '.$e->getMessage());
            }
        }

        if (($probe['kind'] ?? '') === 'manual') {
            $this->line('');
            $this->info('Aplicando resposta JSON do probe «'.($probe['label'] ?? '').'» à cobrança local.');
            if ($this->applyProbeJsonToCharge($clientBase, $charge, (array) ($probe['response_json'] ?? []))) {
                $this->info('Campos ClientBase preenchidos a partir do POST manual.');

                return true;
            }
        }

        return $this->chargeHasRemoteFields($charge->fresh());
    }

    private function chargeHasRemoteFields(?Charge $charge): bool
    {
        if ($charge === null) {
            return false;
        }
        $uuid = trim((string) ($charge->clientbase_product_link_uuid ?? ''));
        $url = trim((string) ($charge->clientbase_checkout_url ?? ''));

        return $uuid !== '' || $url !== '';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function runDirectPayProbesReturning(string $token, string $customerUuid, float $reais, string $billingType): ?array
    {
        $base = rtrim((string) config('services.clientbase.base_url'), '/');
        $path = trim((string) config('services.clientbase.billings_direct_pay_path', '/v1/billings/direct_pay'));
        $path = str_starts_with($path, '/') ? $path : '/'.$path;
        $url = $base.$path;
        $cents = (int) max(1, (int) round($reais * 100));

        foreach ($this->buildDirectPayProbeAttempts($customerUuid, $reais, $billingType) as [$label, $payload]) {
            $this->line('');
            $this->line('Variante (retry): '.$label);
            $this->line('Corpo: '.Str::limit(json_encode($payload, JSON_UNESCAPED_UNICODE), 500));

            $response = $this->postDirectPay($token, $url, $payload);
            $this->line('HTTP '.$response->status().' — '.Str::limit($response->body(), 600));

            if ($this->responseDirectPayOk($response)) {
                $json = $response->json();
                $json = is_array($json) ? $json : [];
                $this->info('>>> SUCESSO no probe «'.$label.'» (vai aplicar à cobrança).');
                $this->line($this->hintAfterSuccessfulProbe($label, $cents, number_format($reais, 2, '.', '')));

                return $this->probeResultFromLabel($label, $cents, $json);
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function probeResultFromLabel(string $label, int $cents, array $json): array
    {
        if (str_starts_with($label, 'float_')) {
            return ['kind' => 'unit', 'unit' => 'reais', 'label' => $label, 'response_json' => $json];
        }
        if (str_starts_with($label, 'string_')) {
            return ['kind' => 'unit', 'unit' => 'reais_string', 'label' => $label, 'response_json' => $json];
        }
        if (str_starts_with($label, 'int_cents_')) {
            return ['kind' => 'unit', 'unit' => 'centavos', 'label' => $label, 'response_json' => $json];
        }
        if (str_starts_with($label, 'int_whole_')) {
            return ['kind' => 'unit', 'unit' => 'reais', 'label' => $label, 'response_json' => $json];
        }

        return ['kind' => 'manual', 'label' => $label, 'response_json' => $json];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function postDirectPay(string $token, string $url, array $payload): Response
    {
        $timeout = (int) config('services.clientbase.timeout', 45);

        return Http::timeout($timeout)
            ->acceptJson()
            ->withToken($token)
            ->asJson()
            ->post($url, $payload);
    }

    private function responseDirectPayOk(Response $response): bool
    {
        return $response->successful() && $response->json('error') !== true;
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function applyProbeJsonToCharge(ClientBaseService $service, Charge $charge, array $json): bool
    {
        try {
            $ref = new ReflectionClass($service);
            $m = $ref->getMethod('extractDirectPayBillingFromResponse');
            $m->setAccessible(true);
            /** @var array{billing_uuid: string, payment_uuid: string, checkout_url: string} $ex */
            $ex = $m->invoke($service, $json);
        } catch (\Throwable) {
            return false;
        }

        if ($ex['billing_uuid'] === '' && $ex['checkout_url'] === '' && $ex['payment_uuid'] === '') {
            return false;
        }

        $charge->forceFill([
            'clientbase_product_link_uuid' => $ex['billing_uuid'] !== '' ? $ex['billing_uuid'] : $charge->clientbase_product_link_uuid,
            'clientbase_checkout_url' => $ex['checkout_url'] !== '' ? $ex['checkout_url'] : $charge->clientbase_checkout_url,
            'clientbase_payment_uuid' => $ex['payment_uuid'] !== '' ? $ex['payment_uuid'] : $charge->clientbase_payment_uuid,
        ])->save();

        return true;
    }

    /**
     * @return list<array{0:string,1:array<string,mixed>}>
     */
    private function buildDirectPayProbeAttempts(string $customerUuid, float $reais, string $billingType): array
    {
        $due = now()->addDays(5)->format('Y-m-d');
        $cents = (int) max(1, (int) round($reais * 100));
        $s2 = number_format($reais, 2, '.', '');

        /** @var list<array{0:string,1:array<string,mixed>}> $attempts */
        $attempts = [];
        foreach ([
            ['float_'.str_replace('.', '_', $s2), (float) $s2],
            ['string_'.$s2, $s2],
            ['int_cents_'.$cents, $cents],
            ['int_whole_reais_'.(int) round($reais), (int) max(1, (int) round($reais))],
        ] as [$label, $value]) {
            $attempts[] = [$label, [
                'customer_uuid' => $customerUuid,
                'value' => $value,
                'due_date' => $due,
                'billing_type' => $billingType,
                'description' => 'Unnicapay probe '.$label,
                'metadata' => ['probe' => 'clientbase:debug-cobranca', 'label' => $label],
            ]];
        }

        $attempts[] = ['amount_billed_string_instead_of_value', [
            'customer_uuid' => $customerUuid,
            'amount_billed' => $s2,
            'due_date' => $due,
            'billing_type' => $billingType,
            'description' => 'Unnicapay probe amount_billed only',
            'metadata' => ['probe' => 'clientbase:debug-cobranca'],
        ]];

        $attempts[] = ['value_and_amount_billed', [
            'customer_uuid' => $customerUuid,
            'value' => (float) $s2,
            'amount_billed' => $s2,
            'due_date' => $due,
            'billing_type' => $billingType,
            'description' => 'Unnicapay probe value+amount_billed',
            'metadata' => ['probe' => 'clientbase:debug-cobranca'],
        ]];

        $altType = $billingType === 'PIX' ? 'BOLETO' : 'PIX';
        $attempts[] = ['float_alt_billing_'.$altType, [
            'customer_uuid' => $customerUuid,
            'value' => (float) $s2,
            'due_date' => $due,
            'billing_type' => $altType,
            'description' => 'Unnicapay probe alt billing_type',
            'metadata' => ['probe' => 'clientbase:debug-cobranca', 'billing' => $altType],
        ]];

        return $attempts;
    }

    private function runDirectPayProbesVerbose(string $token, string $customerUuid, float $reais, string $billingType): void
    {
        $base = rtrim((string) config('services.clientbase.base_url'), '/');
        $path = trim((string) config('services.clientbase.billings_direct_pay_path', '/v1/billings/direct_pay'));
        $path = str_starts_with($path, '/') ? $path : '/'.$path;
        $url = $base.$path;

        $this->line('');
        $this->info('--- Probe POST direct_pay (URL: '.$url.') ---');

        $cents = (int) max(1, (int) round($reais * 100));
        $s2 = number_format($reais, 2, '.', '');

        foreach ($this->buildDirectPayProbeAttempts($customerUuid, $reais, $billingType) as [$label, $payload]) {
            $this->line('');
            $this->line('Variante: '.$label);
            $this->line('Corpo: '.Str::limit(json_encode($payload, JSON_UNESCAPED_UNICODE), 500));

            $response = $this->postDirectPay($token, $url, $payload);
            $this->line('HTTP '.$response->status().' — '.Str::limit($response->body(), 600));

            if ($this->responseDirectPayOk($response)) {
                $this->info('>>> SUCESSO no probe com «'.$label.'».');
                $this->line($this->hintAfterSuccessfulProbe($label, $cents, $s2));

                return;
            }
        }

        $this->warn('Nenhuma variante de probe devolveu HTTP 200 com error=false.');
    }

    private function hintAfterSuccessfulProbe(string $label, int $cents, string $s2): string
    {
        if (str_starts_with($label, 'int_cents_')) {
            return 'Sugestão .env: CLIENTBASE_BILLINGS_DIRECT_PAY_VALUE_UNIT=centavos';
        }
        if (str_starts_with($label, 'string_')) {
            return 'Sugestão .env: CLIENTBASE_BILLINGS_DIRECT_PAY_VALUE_UNIT=reais_string';
        }
        if (str_starts_with($label, 'float_')) {
            return 'Sugestão .env: CLIENTBASE_BILLINGS_DIRECT_PAY_VALUE_UNIT=reais';
        }
        if (str_starts_with($label, 'int_whole_')) {
            return 'A API aceitou valor inteiro em reais.';
        }
        if (str_contains($label, 'amount_billed')) {
            return 'Resposta aplicável em modo manual (amount_billed / corpo não standard).';
        }
        if (str_contains($label, 'alt_billing')) {
            return 'Sucesso com outro billing_type — confirme meios na conta ClientBase.';
        }

        return 'Compare com a documentação Billings/direct_pay.';
    }

    private function resolveMerchant(): ?User
    {
        $uidOpt = $this->option('user');
        if (is_string($uidOpt) && trim($uidOpt) !== '') {
            $u = User::query()->find((int) $uidOpt);
            if ($u === null) {
                $this->error('Utilizador não encontrado: '.$uidOpt);

                return null;
            }

            return $u;
        }

        $users = User::query()
            ->whereHas('role', fn ($q) => $q->where('name', \App\Models\Role::COMERCIANTE))
            ->orderBy('id')
            ->limit(15)
            ->get(['id', 'name', 'email']);

        $eligible = [];
        foreach ($users as $u) {
            if ($u->canSyncChargesToClientBase()) {
                $eligible[] = $u;
            }
        }

        if ($eligible === []) {
            $this->error('Nenhum comerciante elegível (use --user=ID).');

            return null;
        }

        if (count($eligible) > 1) {
            $this->error('Vários comerciantes elegíveis; indique --user=ID: '.implode(', ', array_map(fn ($u) => (string) $u->id, $eligible)));

            return null;
        }

        $u = $eligible[0];
        $this->line('Comerciante único elegível: #'.$u->id.' '.$u->name);

        return $u;
    }

    private function resolveClient(User $user): ?Client
    {
        $cidOpt = $this->option('client');
        if (is_string($cidOpt) && trim($cidOpt) !== '') {
            $c = Client::query()->where('user_id', $user->id)->where('id', (int) $cidOpt)->first();
            if ($c === null) {
                $this->error('Cliente #'.$cidOpt.' não pertence ao comerciante #'.$user->id);

                return null;
            }

            return $c;
        }

        $clients = Client::query()->where('user_id', $user->id)->orderBy('id')->limit(20)->get(['id', 'name']);
        if ($clients->isEmpty()) {
            $this->error('O comerciante não tem clientes CRM. Crie um cliente primeiro.');

            return null;
        }
        if ($clients->count() > 1) {
            $this->error('Vários clientes; use --client=ID: '.$clients->pluck('id')->implode(', '));

            return null;
        }

        return $clients->first();
    }

    private function parseAmountInput(string $raw): float
    {
        $t = str_replace(['R$', ' '], '', trim($raw));
        if (preg_match('/^\d{1,3}(\.\d{3})+,\d+$/', $t)) {
            return round((float) str_replace(['.', ','], ['', '.'], $t), 2);
        }
        if (preg_match('/^\d+,\d+$/', $t)) {
            return round((float) str_replace(',', '.', $t), 2);
        }
        if (is_numeric($t)) {
            return round((float) $t, 2);
        }

        return 0.0;
    }

    private function buildTestCharge(User $user, Client $client, float $amount): Charge
    {
        $due = now()->addDays(7)->startOfDay();

        return Charge::query()->create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'amount' => $amount,
            'status' => Charge::STATUS_PENDENTE,
            'category' => 'Debug clientbase:debug-cobranca',
            'issued_at' => now()->toDateString(),
            'due_date' => $due->toDateString(),
            'payment_method' => 'PIX',
            'charge_kind' => 'unica',
            'collection_reminder_stage' => 0,
        ]);
    }

    private function dumpChargeAmountAttributes(Charge $charge): void
    {
        $attrs = $charge->getAttributes();
        $this->line('getAttributes()[amount]: '.var_export($attrs['amount'] ?? '(absente)', true).' ('.gettype($attrs['amount'] ?? null).')');
        $this->line('charge->amount (cast): '.var_export($charge->amount, true));
    }

    private function dumpServiceFormattedValue(ClientBaseService $service, Charge $charge): void
    {
        $this->line('');
        $this->info('--- Reflexão: montante como o ClientBaseService calcula (direct_pay) ---');
        try {
            $ref = new ReflectionClass($service);
            $mResolve = $ref->getMethod('resolveDirectPayAmountReais');
            $mResolve->setAccessible(true);
            $mFormat = $ref->getMethod('formatDirectPayChargeValue');
            $mFormat->setAccessible(true);
            $reais = $mResolve->invoke($service, $charge);
            $formatted = $mFormat->invoke($service, $charge);
            $this->line('resolveDirectPayAmountReais: '.$reais);
            $this->line('formatDirectPayChargeValue: '.var_export($formatted, true).' (tipo: '.gettype($formatted).')');
            $this->line('JSON do campo value: '.json_encode($formatted));
        } catch (\Throwable $e) {
            $this->warn('Reflexão falhou: '.$e->getMessage());
        }
    }
}
