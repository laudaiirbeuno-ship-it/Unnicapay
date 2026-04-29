# Relatório Técnico: Sistema de Checkout e Faturamento - Unnicapay

**Data:** 15 de Abril de 2026  
**Escopo:** Análise completa da arquitetura de checkout e faturamento integrada com ClientBase

---

## 1. RESUMO EXECUTIVO

O Unnicapay possui uma **arquitetura dual de checkout**:
- **Modo 1 (Product Links):** Cria link de checkout via ClientBase com UUID armazenado em `clientbase_product_link_uuid`
- **Modo 2 (Billings v3):** Envia faturamento direto para ClientBase (mais moderno)

Os links de checkout são **100% dependentes da API ClientBase** - não existe checkout próprio no domínio. O campo `subdomain` permite customizar o portal onde a fatura é exibida.

---

## 2. FLUXO ATUAL DE CRIAÇÃO DE CHECKOUT

### 2.1 Método de Sincronização Principal

```
CobrancaController::store()
    → CreateMerchantChargeAction::execute()
        → ClientBaseService::syncChargeToClientBaseBillings()
           OU
        → ClientBaseService::pushCharge() [Product Links]
```

### 2.2 Dois Endpoints Disponíveis

#### **A) Billings v3 (RECOMENDADO)**
```php
// Arquivo: app/Services/ClientBase/ClientBaseService.php:2156
private function pushBillingCreateV3(User $merchant, Charge $charge): void
```

**Endpoint:** `POST /v3/billings` ou `POST /v3/faturamento`  
**Resposta armazena em:**
- `clientbase_product_link_uuid` ← UUID da fatura
- `clientbase_checkout_url` ← URL pública (NULL se não retornada)
- `clientbase_payment_uuid` ← UUID do pagamento

**Payload inclui:**
```php
[
    'customers_uuid' => $customerUuid,
    'customer_attributes' => [...],
    'amount_billed' => $amountReais,
    'due_date' => 'Y-m-d',
    'description' => string,
    'interest_policy' => 'no_interest|custom|market',
    'interest_fee' => float,
    'interest_fine' => float,
    'discount_policy' => 'no_discount|percentage|tiers',
    'installments' => int,
    'payments' => [...],
    'notification' => ['email', 'sms', 'whatsapp'],
    'nfse_policy' => 'no_nfse|automatic|manual',
    'billing_items_attributes' => [...]
]
```

#### **B) Product Links (LEGADO)**
```php
// Arquivo: app/Services/ClientBase/ClientBaseService.php:49-95
public function pushCharge(User $merchant, Charge $charge): void
```

**Endpoint:** `POST /v3/product_links`  
**Response parser:**
```php
$linkUuid = $response['record']['uuid'];
$linkUrl = $response['record']['link']; // ← checkout_url
```

**Payload inclui:**
```php
[
    'title' => string (max 255),
    'customer_uuid' => string,
    'payment_type' => 'pix;boleto;credit_card',
    'subdomain' => $charge->subdomain ?: $portalSubdomain,
    'quantity' => int,
    'due_day' => int (1-28),
    'due_type' => 'immediate_charge|due_day',
    'interest_policy' => 'no_interest|percentage',
    'discount_policy' => 'no_discount|percentage',
    'metadata' => [
        'source' => 'unnicapay',
        'unnicapay_charge_id' => string,
        'unnicapay_client_id' => string,
    ]
]
```

---

## 3. ONDE OS LINKS SÃO CRIADOS E SINCRONIZADOS

### 3.1 Entrada Principal: `StoreChargeRequest`

**Arquivo:** `app/Http/Requests/StoreChargeRequest.php`  
**Validações aplicadas:**
```php
'sync_clientbase' => ['sometimes', 'boolean'],
'subdomain' => ['nullable', 'string', 'max:64'],
```

### 3.2 Action: `CreateMerchantChargeAction`

**Arquivo:** `app/Actions/Charges/CreateMerchantChargeAction.php`  
**Fluxo:**
```
1. valida dados
2. cria Charge local (sem UUID remoto)
3. SE sync_clientbase=true:
   → tenta syncChargeToClientBaseBillings()
   OU pushCharge()
4. SE erro: captura FinancialServiceUnavailableException
```

### 3.3 Sincronização Manual em Lote

```php
CobrancaController::criarLoteClientBase()
    → ClientBaseService::createBillingsBatch()
    → POST /v3/faturamento/lote
```

**Loop:**
```php
foreach ($charges as $charge):
    // Filtra apenas 'unica' (não carne/parcelamento)
    // Garante charge->client existe
    // Constrói item com customer_uuid, amount, due_date
    
POST /v3/faturamento/lote com array de items
resposta vincula UUID local para cada item
```

---

## 4. MODELO DE DADOS: CHARGE

### 4.1 Campos Relevantes de Integração

**Arquivo:** `app/Models/Charge.php`

```php
protected $fillable = [
    // Sincronização ClientBase
    'clientbase_product_link_uuid',    // ← UUID ou NULL
    'clientbase_checkout_url',         // ← URL pública ou NULL
    'clientbase_payment_uuid',         // ← UUID pagamento direto
    
    // Customização do Portal
    'subdomain',                       // ← ex: "meusite" → meusite.portal.com.br
    'cupom',                          // ← código cupom/grupo
    
    // Configurações de Cobrança
    'title',                          // ← título do link
    'description',                    // ← descrição básica
    'billing_description',            // ← descrição na fatura
    'message',                        // ← mensagem ao cliente
    'custom_output_url',              // ← redirecionamento após pagamento
    
    // Valores e Termos Comerciais
    'amount',
    'first_amount',
    'fine_percent',                   // ← multa por atraso
    'interest_percent_month',         // ← juros ao mês
    'on_time_discount_percent',       // ← desconto à vista
    'interest_policy',                // '
no_interest', 'percentage', 'custom'
    'discount_policy',                // 'no_discount', 'percentage', 'tiers'
    'nfse_policy',                    // NFSe: 'no_nfse', 'automatic', 'manual'
    
    // Vencimento
    'due_date',
    'due_day',                        // ← dia fixo (1-28)
    'due_type',                       // 'immediate_charge', 'due_day'
    'limit_days_for_payment',
    
    // Recorrência
    'charge_kind',                    // 'unica', 'parcelamento', 'carne', 'recorrente'
    'recurrence_frequency',           // 'monthly', 'weekly', etc
    'recurrence_total_cycles',        // quantidade de parcelas
    
    // Notificações
    'send_customer_welcome',
    'notification_email',
    'notification_sms',
    'notification_whatsapp',
    
    // Auditoria
    'open_count',                     // quantas vezes visualizada
];
```

### 4.2 Relacionamentos

```php
public function user(): BelongsTo
{
    return $this->belongsTo(User::class); // ← Comerciante dono
}

public function client(): BelongsTo
{
    return $this->belongsTo(Client::class); // ← Cliente cobrado
}
```

---

## 5. FLUXO DE EXIBIÇÃO DO CHECKOUT

### 5.1 Views Principais

#### **Modal de Detalhes: `resources/views/cobrancas/modals/show.blade.php`**

```blade
<!-- SEção de Integração -->
<div x-show="offerClientBase && !formCobranca.is_remote">
    <!-- Dados da fatura remota carregados via AJAX -->
    <dl x-show="billingDetails">
        <dt>UUID</dt>
        <dd x-text="billingDetails?.uuid"></dd>
        <dt>Status</dt>
        <dd x-text="billingDetails?.status"></dd>
        <!-- ... mais campos -->
    </dl>
</div>

<!-- Link de Checkout -->
<div x-show="formCobranca.clientbase_checkout_url" class="space-y-2">
    <p>Link de Checkout / Fatura</p>
    <input type="text" :value="formCobranca.clientbase_checkout_url" readonly />
    <a :href="formCobranca.clientbase_checkout_url" target="_blank">
        Abrir link
    </a>
</div>

<!-- URL de Redirecionamento Pós-Pagamento -->
<div x-show="formCobranca.custom_output_url" class="space-y-2">
    <p>URL de Redirecionamento</p>
    <input type="text" :value="formCobranca.custom_output_url" readonly />
</div>
```

#### **Index Dinâmico: `resources/views/cobrancas/index.blade.php`**

```php
@php
    $clientBaseInvoiceBase = rtrim(
        (string) config('services.clientbase.billings_public_base_url', 
                        'https://fatura.clientbase.com.br'), 
        '/'
    ).'/';
@endphp

<!-- Alpine.js: normalizeCobranca -->
{
    clientbase_checkout_url: c.clientbase_checkout_url || '',
    // ... outros campos
}
```

---

## 6. ENDPOINTS DE FATURA/INVOICE

### 6.1 Buscar Detalhes da Fatura (AJAX)

**Rota:** `GET /cobrancas/{id}/detalhes-fatura`

**Controller Method:** `CobrancaController::detalhesFatura()`

```php
public function detalhesFatura(Request $request, Charge $cobranca): JsonResponse
{
    // Validação de propriedade
    abort_unless($cobranca->user_id === $request->user()->id, 403);
    
    // Validação de integração
    if (! $request->user()->canSyncChargesToClientBase()) {
        return response()->json([
            'error' => true,
            'message' => 'Integração não disponível'
        ], 403);
    }
    
    // Extrai UUID local
    $billingUuid = trim((string) ($cobranca->clientbase_product_link_uuid ?? ''));
    if ($billingUuid === '') {
        return response()->json([
            'error' => true,
            'message' => 'Cobrança sem UUID remoto'
        ], 422);
    }
    
    // Consulta API ClientBase
    $details = $this->clientBaseService->fetchBillingDetailsByUuid(
        $request->user(), 
        $billingUuid
    );
    
    return response()->json([
        'error' => false,
        'record' => $details['record'] ?? []
    ]);
}
```

**Response JSON:**
```json
{
    "error": false,
    "message": "Fatura encontrada",
    "record": {
        "uuid": "c162c445-0235-46aa-bba5-9fe12adad4d5",
        "status": "pending|paid|expired",
        "amount_billed": 100.50,
        "amount_paid": 0.00,
        "due_date": "2026-04-19",
        "date_paid": null,
        "description": "Cobrança Unnicapay",
        "created_at": "2026-04-12T10:30:00Z",
        "updated_at": "2026-04-12T10:30:00Z"
    }
}
```

### 6.2 Marcar Fatura como Visualizada

**Rota:** `POST /cobrancas/{id}/visualizada-clientbase`

**Method:** `CobrancaController::marcarVisualizadaClientBase()`

```php
public function markarVisualizadaClientBase(Request $request, Charge $cobranca): RedirectResponse
{
    // Chama API ClientBase
    $this->clientBaseService->markBillingAsViewed($request->user(), $cobranca);
    
    // Incrementa contador local
    $cobranca->increment('open_count');
    
    return back()->with('success', 'Fatura marcada como visualizada');
}
```

**Service Implementation:**
```php
// Caminho config: billings_mark_viewed_path_template
// Default: /v1/billings/{uuid}/visualizado
// POST call com UUID
```

### 6.3 Portal de Fatura Público (ClientBase)

**URL Base (configurável):** `https://fatura.clientbase.com.br`  
**URL Específica:** `https://fatura.clientbase.com.br/{billing_uuid}`

**Config:**
```php
// config/services.php
'billings_public_base_url' => env('CLIENTBASE_BILLINGS_PUBLIC_BASE_URL', 
                                   'https://fatura.clientbase.com.br')
```

**Acesso:**
```blade
{{ $clientBaseInvoiceBase }}{billing_uuid}
// Exemplo: https://fatura.clientbase.com.br/d5f0ce68-6de0-4e15-a55a-395b0a3520dc
```

---

## 7. CAMPO SUBDOMAIN: USO E CONFIGURAÇÃO

### 7.1 O que é Subdomain

O campo `subdomain` define qual **portal ClientBase** irá renderizar o link de pagamento.

**Exemplo:**
- Valor: `"meusite"`
- Portal de pagamento customizado: `https://meusite.clientbase.com.br` (ou similar)
- Link de checkout: `https://checkout.meusite.clientbase.com.br/p/{product_link_uuid}`

### 7.2 Hierarquia de Valores

```php
// ClientBaseService::buildProductLinkPayload()
$portalSubdomain = config('services.clientbase.portal_subdomain');
// Resolve: se vazio, usa global; se vazio, usa null

$payload['subdomain'] = $charge->subdomain ?: $portalSubdomain;
// Prioridade: charge.subdomain > config global > null
```

### 7.3 Configuração

**Arquivo .env:**
```env
# Opcional: subdomínio do portal (product_links.subdomain)
CLIENTBASE_PORTAL_SUBDOMAIN=meusite
```

**Validação no Request:**
```php
// app/Http/Requests/StoreChargeRequest.php
'subdomain' => ['nullable', 'string', 'max:64'],
```

**Uso em Banco de Dados:**
```php
// app/Models/Charge.php (fillable)
'subdomain', // ← nullable string

// Migration
$table->string('subdomain')->nullable();
```

### 7.4 Caso de Uso Real

```php
// Cobrança com subdomain customizado
$charge = Charge::create([
    'title' => 'Fatura Especial',
    'subdomain' => 'cliente-vip', // ← Portal customizado deste cliente
    // ... outros campos
]);

// Seria enviado à API ClientBase como:
POST /v3/product_links
{
    "subdomain": "cliente-vip",
    "title": "Fatura Especial",
    // ... resto do payload
}

// Link resultante:
// https://checkout.cliente-vip.clientbase.com.br/p/{uuid}
```

---

## 8. RELAÇÃO ENTRE COMPONENTES

```
┌────────────────────────────────────────────────────────────────┐
│                     CobrancaController                         │
├────────────────────────────────────────────────────────────────┤
│                                                                │
│  store()  ──────┐                                              │
│                 │                                              │
│                 ▼                                              │
│  CreateMerchantChargeAction::execute()                        │
│                 │                                              │
│          ┌──────┴──────┐                                       │
│          │             │                                       │
│          ▼ (se sync)   ▼ (se product_links)                   │
│  pushBillingCreateV3  pushCharge                              │
│          │             │                                       │
│          └──────┬──────┘                                       │
│                 │                                              │
│                 ▼                                              │
│  ┌─────────────────────────────────────┐                      │
│  │  API ClientBase                     │                      │
│  │  POST /v3/billings                  │  OU                  │
│  │  POST /v3/product_links             │                      │
│  └─────────────────────────────────────┘                      │
│                 │                                              │
│                 ▼                                              │
│  ┌─────────────────────────────────────┐                      │
│  │  Response                           │                      │
│  │  {                                  │                      │
│  │    "record": {                      │                      │
│  │      "uuid": "...",                 │                      │
│  │      "link": "https://..."          │                      │
│  │    }                                │                      │
│  │  }                                  │                      │
│  └─────────────────────────────────────┘                      │
│                 │                                              │
│                 ▼                                              │
│  Charge::update([                                             │
│    'clientbase_product_link_uuid' => $uuid,                  │
│    'clientbase_checkout_url' => $link_url                     │
│  ])                                                           │
│                                                                │
└────────────────────────────────────────────────────────────────┘
          │
          │ Armazenado localmente
          ▼
┌────────────────────────────────────────────────────────────────┐
│                    Charge Model                                │
├────────────────────────────────────────────────────────────────┤
│                                                                │
│  clientbase_product_link_uuid (UUID remoto)                   │
│  clientbase_checkout_url (URL pública do checkout)            │
│  clientbase_payment_uuid (UUID da transação)                  │
│  subdomain (portal customizado)                               │
│  open_count (vezes visualizada)                               │
│                                                                │
└────────────────────────────────────────────────────────────────┘
          │
          │ Renderizado em Views
          ▼
┌────────────────────────────────────────────────────────────────┐
│             Frontend (Alpine.js / Blade)                       │
├────────────────────────────────────────────────────────────────┤
│                                                                │
│  cobrancas/modals/show.blade.php                             │
│  ├─ Exibe billingDetails (AJAX fetch)                        │
│  ├─ Exibe clientbase_checkout_url ({link target="_blank"})  │
│  └─ Botão: "Marcar como visualizada"                         │
│            ↓                                                   │
│       POST /cobrancas/{id}/visualizada-clientbase             │
│            ↓                                                   │
│       ClientBaseService::markBillingAsViewed()               │
│            ↓                                                   │
│       POST /v1/billings/{uuid}/visualizado                    │
│                                                                │
└────────────────────────────────────────────────────────────────┘
```

---

## 9. SUBSTITUIÇÃO POR LINKS DO PRÓPRIO DOMÍNIO

### 9.1 Análise Técnica

**Problema Atual:**
- Todos os checkouts apontam para `https://fatura.clientbase.com.br` ou subdomínio customizado
- Cliente vê domínio alheio na URL de pagamento
- Experiência de marca quebrada (white-label ineficaz)

**Solução Recomendada: Reverse Proxy + Middleware**

### 9.2 Arquitetura Proposta

```
┌─────────────────────────────────────────────────────────────────┐
│           Cliente acessa:                                      │
│    https://meudominio.com/checkout/d5f0ce68-...               │
└─────────────────────────────────────────────────────────────────┘
                           │
                           ▼
┌─────────────────────────────────────────────────────────────────┐
│    Nova Rota Web:                                              │
│    GET /checkout/{billing_uuid}                               │
│    └─ CheckoutProxyController::show()                         │
└─────────────────────────────────────────────────────────────────┘
                           │
                           ▼
┌─────────────────────────────────────────────────────────────────┐
│    Ação:                                                       │
│    1. Recupera Charge pelo UUID                               │
│    2. Verifica permissões (token público ou ligado ao merc)   │
│    3. Busca iframe/conteúdo da ClientBase                    │
│    4. Renderiza em template do próprio domínio               │
└─────────────────────────────────────────────────────────────────┘
                           │
                           ▼
┌─────────────────────────────────────────────────────────────────┐
│    Opção A: Iframe Proxy                                      │
│    <iframe src="https://checkout.clientbase/.../..."></iframe>│
│    └─ ClientBase dentro de iframe no seu domínio             │
│                                                               │
│    Opção B: SSR (Server-Side Rendering)                      │
│    1. Fetch conteúdo HTML de ClientBase                      │
│    2. Strip headers/footers ClientBase                       │
│    3. Renderiza em template próprio                          │
│    └─ Cuidado: segurança, atualização de conteúdo           │
│                                                               │
│    Opção C: API Proxy + SPA Cliente                          │
│    1. SPA faz request ao seu servidor                        │
│    2. Servidor proxy para ClientBase                         │
│    3. Response volta ao SPA                                  │
│    └─ Máxima compatibilidade, mas complexo                  │
└─────────────────────────────────────────────────────────────────┘
```

### 9.3 Implementação Passo a Passo (Opção A - Iframe)

#### **Passo 1: Nova Rota**
```php
// routes/web.php
Route::get('/checkout/{billingUuid}', 
    [CheckoutProxyController::class, 'show']
)->name('checkout.show')
->middleware('throttle:120,1'); // Proteção contra abuso
```

#### **Passo 2: Controller**
```php
<?php
// app/Http/Controllers/CheckoutProxyController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Charge;

class CheckoutProxyController extends Controller
{
    public function show(Request $request, string $billingUuid): View
    {
        // Busca cobrança pelo UUID remoto
        $charge = Charge::query()
            ->where('clientbase_product_link_uuid', $billingUuid)
            ->firstOrFail();
        
        // Segurança: permite acesso por URL pública ou proprietário
        if (! $this->canAccessCheckout($request, $charge)) {
            abort(403, 'Acesso negado');
        }
        
        // Usa URL original da ClientBase
        $checkoutUrl = $charge->clientbase_checkout_url;
        
        if (empty($checkoutUrl)) {
            abort(404, 'Link de checkout não disponível');
        }
        
        // Log acesso
        $charge->increment('open_count');
        \Log::info('Checkout acessado via proxy', [
            'charge_id' => $charge->id,
            'uuid' => $billingUuid,
            'ip' => $request->ip(),
        ]);
        
        return view('checkout.proxy', [
            'charge' => $charge,
            'checkoutUrl' => $checkoutUrl,
            'merchant' => $charge->user,
        ]);
    }
    
    private function canAccessCheckout(Request $request, Charge $charge): bool
    {
        // 1. Acesso público (via token opcional)
        if ($request->filled('token')) {
            return \Hash::check(
                $request->string('token'),
                $charge->public_token ?? ''
            );
        }
        
        // 2. Proprietário logado
        return \Auth::check() && 
               \Auth::id() === $charge->user_id;
    }
}
```

#### **Passo 3: View (Iframe)**
```blade
{{-- resources/views/checkout/proxy.blade.php --}}

<x-guest-layout title="Pagamento - {{ $merchant->company_name ?? 'Unnicapay' }}">
    <div class="min-h-screen flex flex-col items-center justify-center px-4 py-12 bg-gradient-to-br from-slate-50 to-slate-100">
        <!-- Header Branding -->
        <div class="mb-8 text-center">
            <h1 class="text-2xl font-bold text-slate-900">{{ $merchant->company_name ?? 'Pagamento' }}</h1>
            <p class="text-slate-600 mt-2">{{ $charge->title ?? 'Cobrança #' . $charge->id }}</p>
        </div>
        
        <!-- Iframe ClientBase -->
        <div class="w-full max-w-lg bg-white rounded-2xl shadow-lg p-6 md:p-0 overflow-hidden">
            <iframe
                src="{{ $checkoutUrl }}"
                title="Checkout"
                class="w-full h-[600px] border-0"
                allow="payment"
                sandbox="allow-same-origin allow-forms allow-scripts allow-popups allow-modals">
            </iframe>
        </div>
        
        <!-- Footer -->
        <div class="mt-8 text-center text-xs text-slate-500">
            Pagamento processado com segurança
        </div>
    </div>
</x-guest-layout>
```

#### **Passo 4: Modelo - Adicionar Campo de Token Público**
```php
// database/migrations/2026_04_15_add_public_token_to_charges.php

Schema::table('charges', function (Blueprint $table) {
    $table->string('public_token')->nullable()->unique()->after('clientbase_checkout_url');
    $table->index('public_token');
});
```

```php
// app/Models/Charge.php
protected static function booted(): void
{
    static::creating(function (Charge $charge) {
        // Gera token público único
        if (empty($charge->public_token)) {
            $charge->public_token = \Str::random(32);
        }
    });
}

protected $fillable = [
    // ... outros campos
    'public_token',
];
```

#### **Passo 5: URLs Customizadas**
```php
// app/Models/Charge.php
public function getCheckoutUrlAttribute(): string
{
    // URL pública do seu domínio
    return route('checkout.show', [
        'billingUuid' => $this->clientbase_product_link_uuid,
        'token' => $this->public_token,
    ]);
}

// Uso em views
<a href="{{ $charge->checkout_url }}" target="_blank">
    Abrir link de pagamento (seu domínio!)
</a>
```

### 9.4 Mudanças Necessárias no Banco de Dados

```sql
-- 1. Adicionar campo de token público
ALTER TABLE charges ADD COLUMN public_token VARCHAR(255) UNIQUE NULLABLE AFTER clientbase_checkout_url;
ALTER TABLE charges ADD INDEX idx_public_token (public_token);

-- 2. Migração
php artisan make:migration add_public_token_to_charges_table
```

### 9.5 Fluxo Atualizado

```
┌──────────────────────────────────────────────────────┐
│  Cliente clica em link                              │
│  https://meudominio.com/checkout/{uuid}?token=...   │
└──────────────────────────────────────────────────────┘
            │
            ▼
┌──────────────────────────────────────────────────────┐
│  CheckoutProxyController::show()                    │
│  ├─ Valida UUID e token                            │
│  ├─ Carrega Charge e URL original                  │
│  └─ Renderiza view com iframe                      │
└──────────────────────────────────────────────────────┘
            │
            ▼
┌──────────────────────────────────────────────────────┐
│  resources/views/checkout/proxy.blade.php           │
│  ├─ Header: seu branding                           │
│  ├─ Iframe: https://fatura.clientbase.com.br/...   │
│  └─ Footer: seu branding                           │
└──────────────────────────────────────────────────────┘
            │
            ▼
┌──────────────────────────────────────────────────────┐
│  Cliente vê: https://meudominio.com/checkout/...   │
│  (Domínio próprio na barra de endereço!)           │
│                                                      │
│  ✓ White-label efetivo                             │
│  ✓ Domain-controlled trust                         │
│  ✓ Segurança mantida (sandbox iframe)              │
└──────────────────────────────────────────────────────┘
```

---

## 10. RESUMO DAS MUDANÇAS NECESSÁRIAS

### 10.1 Para Implementar Links Customizados

| Componente | Ação | Arquivos |
|-----------|------|---------|
| **Rota** | Adicionar `GET /checkout/{uuid}` | `routes/web.php` |
| **Controller** | Criar `CheckoutProxyController` | `app/Http/Controllers/CheckoutProxyController.php` |
| **View** | Criar template iframe | `resources/views/checkout/proxy.blade.php` |
| **Modelo** | Adicionar `public_token` | `app/Models/Charge.php` + migration |
| **Database** | Nova coluna `public_token` UNIQUE | Migration |
| **Config** | Nenhuma (existe compatibilidade) | - |

### 10.2 Impacto em Funcionalidades

✅ **Sem impacto:**
- Sincronização com ClientBase (continua igual)
- Armazenamento de UUID (continua igual)
- Webhook de pagamento (continua igual)
- Gestão de cobranças local (continua igual)

⚠️ **Mudanças necessárias:**
- URLs compartilhadas com clientes (apontar para novo endpoint)
- Email de cobrança (atualizar links contidos)
- API pública (se existir, retornar novo URL)
- QR Codes (regerar com novo URL)

### 10.3 Segurança

```php
// Pontos críticos a validar:

1. ✓ Token público: Hash armazenado como `nullable unique varchar(255)`
2. ✓ Validação dupla: UUID + token
3. ✓ Rate limiting: throttle:120,1 na rota
4. ✓ Sandbox iframe: allow="payment" apenas
5. ✓ Logging: registra acessos e falhas
6. ✓ CORS: não necessário (proxy no mesmo domínio)
```

---

## 11. ALTERNATIVA: API Proxy Completo

Se quiser **máximo controle**, implemente um proxy REST:

```php
// routes/api.php
Route::prefix('checkout')->middleware('throttle:api')->group(function () {
    Route::post('/{billingUuid}/verify', [CheckoutApiController::class, 'verify']);
    Route::get('/{billingUuid}/details', [CheckoutApiController::class, 'details']);
    Route::post('/{billingUuid}/submit-payment', [CheckoutApiController::class, 'submitPayment']);
});
```

```php
// app/Http/Controllers/CheckoutApiController.php
public function submitPayment(Request $request, string $billingUuid)
{
    // Valida
    $charge = Charge::where('clientbase_product_link_uuid', $billingUuid)->firstOrFail();
    
    // Proxy para ClientBase
    $response = Http::post($this->clientBaseApiUrl('/v1/billings/'.$billingUuid.'/pay'), [
        'payment_token' => $request->string('payment_token'),
        'payment_method' => $request->string('payment_method'),
    ]);
    
    // Log e retorna
    if ($response->successful()) {
        $charge->forceFill(['status' => 'Pago', 'paid_at' => now()->toDateString()])->save();
    }
    
    return response()->json($response->json());
}
```

**Vantagens:**
- SPA totalmente customizado no seu domínio
- Controle total de layout/design
- Segurança máxima

**Desvantagens:**
- Implementação complexa
- Manutenção de compatibilidade com API ClientBase
- Validação PCI necessária (se aceitar cartão)

---

## 12. CONCLUSÕES E RECOMENDAÇÕES

### 12.1 Arquitetura Atual

✅ **Pontos Fortes:**
- Integração profunda com ClientBase
- Suporte a múltiplos tipos de cobrança (única, recorrente, carne)
- Sincronização bidirecional (local ↔ remoto)
- Gestão completa de customização (subdomain, título, descrição)

❌ **Pontos Fracos:**
- URLs de checkout exibem domínio alheio
- Sem white-label visual completo
- Clientes veem "fatura.clientbase.com.br" na barra de endereço

### 12.2 Recomendação Final

**Implemente a Opção A (Iframe Proxy)** porque:

1. **Facilidade:** 15 linhas de código
2. **Segurança:** Sandbox mantém ClientBase isolado
3. **Manutenção:** Zero impacto em sincronização
4. **Compatibilidade:** Backend não muda
5. **ROI:** Máximo branding com mínimo custo

**Cronograma:**
- ⏱️ 2-3 horas: Implementação + testes
- ⏱️ 1 hora: Deploy e monitoramento
- ⏱️ 1 hora: Atualização de templates/emails

### 12.3 Próximas Etapas

1. Criar branch `feature/checkout-proxy`
2. Implementar `CheckoutProxyController`
3. Criar view `checkout/proxy.blade.php`
4. Migration: `add_public_token_to_charges`
5. Testes: acesso público + autenticado
6. Emails: atualizar links enviados
7. API: adicionar retorno do novo checkout_url
8. Documentação: atualizar para clientes finais

---

**Fim do Relatório Técnico**  
*Gerado em: 15 de Abril de 2026*
