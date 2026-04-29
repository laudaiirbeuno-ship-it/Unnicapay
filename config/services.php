<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL').'/auth/google/callback'),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-1.5-flash'),
    ],

    'smsmarket' => [
        'base_url' => env('SMSMARKET_BASE_URL', 'https://api.smsmarket.com.br'),
        'send_url' => env('SMSMARKET_SEND_URL'),
        'timeout' => (int) env('SMSMARKET_TIMEOUT', 20),
    ],

    'wppconnect' => [
        'base_url' => env('WPPCONNECT_BASE_URL', 'http://wppconnect:21465'),
        'session' => env('WPPCONNECT_SESSION', 'unnicapay'),
        'token' => env('WPPCONNECT_TOKEN'),
        'secret_key' => env('WPPCONNECT_SECRET_KEY'),
        'timeout' => (int) env('WPPCONNECT_TIMEOUT', 20),
    ],

    'clientbase' => [
        'base_url' => env('CLIENTBASE_API_URL', 'https://api.clientbase.com.br'),
        'timeout' => (int) env('CLIENTBASE_API_TIMEOUT', 45),
        /**
         * GET Merchant — saldo / dados da conta autenticada (JWT MASTER = comerciante raiz na ClientBase).
         *
         * @see https://api.clientbase.com.br/doc#tag/Merchant/paths/~1v1~1merchants~1balance/get
         */
        'master_connection_path' => trim((string) env('CLIENTBASE_MASTER_CONNECTION_PATH', '/v1/merchants/balance')),
        /** Parâmetros de query fundidos no GET (ex.: versão da API, filtros indicados na doc). JSON em .env */
        'merchants_balance_query_extra' => json_decode((string) env('CLIENTBASE_MERCHANTS_BALANCE_QUERY_EXTRA', '{}'), true) ?: [],
        /**
         * GET Customer — detalhe do contacto após registo (placeholder {customer_uuid}).
         * Ex.: /v3/customers/{customer_uuid} — usado para atualizar o espelho local com todos os campos devolvidos pela API.
         */
        'customers_show_path_template' => trim((string) env('CLIENTBASE_CUSTOMERS_SHOW_PATH_TEMPLATE', '/v3/customers/{customer_uuid}')),
        /**
         * JWT da conta MASTER na ClientBase (única conta de gateway da plataforma SaaS).
         * Comerciantes não usam chave própria: o Unnicapay envia todas as operações ClientBase com este token (ou o do superadmin em Integrações).
         */
        'master_api_token' => env('CLIENTBASE_MASTER_API_TOKEN'),
        /** Utilizador SUPERADMIN cujo token do perfil é usado se master_api_token estiver vazio. */
        'master_user_id' => env('CLIENTBASE_MASTER_USER_ID'),
        'default_customer_group_uuid' => env('CLIENTBASE_DEFAULT_CUSTOMER_GROUP_UUID'),
        /**
         * UUID de um produto criado na ClientBase (catálogo). Usado em Product Links / billing_items_attributes.
         *
         * @see https://api.clientbase.com.br/doc#tag/Products
         */
        'default_product_uuid' => env('CLIENTBASE_DEFAULT_PRODUCT_UUID'),
        /**
         * Product Links (POST) — corpo alinhado ao schema público.
         * @see https://api.clientbase.com.br/doc#tag/Product-Links
         */
        /**
         * Cobranças — listagem GET (tag Billings) e criação via direct_pay.
         *
         * @see https://api.clientbase.com.br/doc#tag/Billings
         * @see https://api.clientbase.com.br/doc#tag/Billings/paths/~1v1~1billings~1direct_pay/post
         */
        'billings_list_path' => trim((string) env('CLIENTBASE_BILLINGS_LIST_PATH', '/v1/billings')),
        'billings_list_query_extra' => json_decode((string) env('CLIENTBASE_BILLINGS_LIST_QUERY_EXTRA', '{"per":100}'), true) ?: [],
        /**
         * Se true, o GET de cobranças envia customer_uuid = contacto do comerciante na ClientBase.
         * Por defeito false: as cobranças direct_pay ficam no customer do cliente CRM (outro UUID); filtrar
         * só pelo comerciante esconde essas linhas na API e no contador remoto.
         */
        'billings_list_attach_merchant_customer_uuid' => filter_var(
            env('CLIENTBASE_BILLINGS_LIST_ATTACH_MERCHANT_CUSTOMER_UUID', 'false'),
            FILTER_VALIDATE_BOOL
        ),
        'billings_direct_pay_path' => trim((string) env('CLIENTBASE_BILLINGS_DIRECT_PAY_PATH', '/v1/billings/direct_pay')),
        'billings_direct_pay_payload_extra' => json_decode((string) env('CLIENTBASE_BILLINGS_DIRECT_PAY_PAYLOAD_EXTRA', '{}'), true) ?: [],
        'billings_direct_pay_enabled' => filter_var(env('CLIENTBASE_BILLINGS_DIRECT_PAY_ENABLED', 'true'), FILTER_VALIDATE_BOOL),
        /** Criação de faturamento moderno (POST /v3/billings). */
        'billings_create_enabled' => filter_var(env('CLIENTBASE_BILLINGS_CREATE_ENABLED', 'true'), FILTER_VALIDATE_BOOL),
        'billings_create_path' => trim((string) env('CLIENTBASE_BILLINGS_CREATE_PATH', '/v3/billings')),
        'billings_create_payload_extra' => json_decode((string) env('CLIENTBASE_BILLINGS_CREATE_PAYLOAD_EXTRA', '{}'), true) ?: [],
        /**
         * Incluir cartão parcelado no POST de criação de fatura. Se false, só PIX/boleto no payload (útil quando a API
         * valida o plano de cartão mesmo para quem paga no PIX).
         */
        'billings_create_include_credit_card_installments' => filter_var(env('CLIENTBASE_BILLINGS_CREATE_INCLUDE_CREDIT_CARD_INSTALLMENTS', 'true'), FILTER_VALIDATE_BOOL),
        /**
         * Parcelamento no cartão: a ClientBase valida valor mínimo por parcela no plano inteiro.
         * Não enviamos credit_card_installments quando o valor total é menor que este mínimo (PIX/boleto seguem).
         * max_installments = min(teto, piso(valor / mínimo)) quando o cartão entra no payload.
         */
        'billings_create_max_installments' => max(1, min(24, (int) env('CLIENTBASE_BILLINGS_CREATE_MAX_INSTALLMENTS', 12))),
        'billings_create_max_installments_without_fee' => max(0, min(24, (int) env('CLIENTBASE_BILLINGS_CREATE_MAX_INSTALLMENTS_WITHOUT_FEE', 3))),
        'billings_installment_min_installment_reais' => (float) env('CLIENTBASE_BILLINGS_INSTALLMENT_MIN_INSTALLMENT_REAIS', 5.0),
        /** payment_type na ClientBase para cobrança com meio TED no modal (ajuste conforme a doc da conta). */
        'billings_payment_type_for_ted' => trim((string) env('CLIENTBASE_BILLINGS_PAYMENT_TYPE_FOR_TED', 'bank_transfer')),
        /**
         * Valor no POST direct_pay: «reais» = número JSON em reais (recomendado — evita HTTP 400 «Valor inválido» com string);
         * «reais_string» = string com 2 casas; «centavos» = inteiro (ex.: 15000 = R$ 150,00).
         */
        'billings_direct_pay_value_unit' => trim((string) env('CLIENTBASE_BILLINGS_DIRECT_PAY_VALUE_UNIT', 'reais')),
        /** Mínimo em reais para cobrança única (direct_pay). Alinhe ao mínimo da conta ClientBase (ex.: 5.00). */
        'billings_direct_pay_min_reais' => (float) env('CLIENTBASE_BILLINGS_DIRECT_PAY_MIN_REAIS', 0.01),
        /** Sem fallback para Product Links: cobrança única usa apenas direct_pay. */
        'billings_direct_pay_fallback_to_product_link' => false,
        /** DELETE ao remover cobrança local: base da tag Billings (ex.: /v1/billings). */
        'billings_delete_path' => trim((string) env('CLIENTBASE_BILLINGS_DELETE_PATH', '/v1/billings')),
        /** Cancelamento com justificativa (tag Billings): /v1/billings/{uuid}/cancelar */
        'billings_cancel_path_template' => trim((string) env('CLIENTBASE_BILLINGS_CANCEL_PATH_TEMPLATE', '/v1/billings/{uuid}/cancelar')),
        'billings_cancel_default_reason' => trim((string) env('CLIENTBASE_BILLINGS_CANCEL_DEFAULT_REASON', 'erro_de_configuração')),
        'billings_cancel_count_in_metrics' => filter_var(env('CLIENTBASE_BILLINGS_CANCEL_COUNT_IN_METRICS', 'true'), FILTER_VALIDATE_BOOL),
        'billings_cancel_payload_extra' => json_decode((string) env('CLIENTBASE_BILLINGS_CANCEL_PAYLOAD_EXTRA', '{}'), true) ?: [],
        /**
         * URL pública da fatura no portal ClientBase (abrir no navegador: base + UUID do billing).
         * Ex.: https://fatura.clientbase.com.br/d5f0ce68-6de0-4e15-a55a-395b0a3520dc
         *
         * @see https://fatura.clientbase.com.br/
         */
        'billings_public_base_url' => rtrim((string) env('CLIENTBASE_BILLINGS_PUBLIC_BASE_URL', 'https://fatura.clientbase.com.br'), '/'),
        /** Obter fatura (GET /v1/billings/{uuid}). */
        'billings_show_path_template' => trim((string) env('CLIENTBASE_BILLINGS_SHOW_PATH_TEMPLATE', '/v1/billings/{uuid}')),
        /** Fallback legado para detalhes (GET /v1/faturamento/{uuid}/fatura). */
        'billings_show_legacy_path_template' => trim((string) env('CLIENTBASE_BILLINGS_SHOW_LEGACY_PATH_TEMPLATE', '/v1/faturamento/{uuid}/fatura')),
        /** Atualizar faturamento (tag Billings): /v3/billings/{uuid} */
        'billings_update_path_template' => trim((string) env('CLIENTBASE_BILLINGS_UPDATE_PATH_TEMPLATE', '/v3/billings/{uuid}')),
        'billings_update_payload_extra' => json_decode((string) env('CLIENTBASE_BILLINGS_UPDATE_PAYLOAD_EXTRA', '{}'), true) ?: [],
        /** Marcar faturamento como visualizado (tag Billings): /v1/billings/{uuid}/visualizado */
        'billings_mark_viewed_path_template' => trim((string) env('CLIENTBASE_BILLINGS_MARK_VIEWED_PATH_TEMPLATE', '/v1/billings/{uuid}/visualizado')),
        /**
         * Remoção remota da cobrança: por defeito usa apenas Billings (sem Product Links).
         *
         * Valores aceitos: billings | try_both | product_links
         * @see https://api.clientbase.com.br/doc#tag/Billings
         */
        'charges_delete_on_destroy' => filter_var(env('CLIENTBASE_CHARGES_DELETE_ON_DESTROY', 'true'), FILTER_VALIDATE_BOOL),
        'charges_delete_strategy' => trim((string) env('CLIENTBASE_CHARGES_DELETE_STRATEGY', 'billings')),
        /**
         * Marcar como paga na ClientBase ao definir status «Pago» manualmente no Unnicapay.
         * Use placeholders {billing_uuid} (UUID guardado em clientbase_product_link_uuid — billing ou link) e opcionalmente {payment_uuid}.
         * Deixe vazio para não chamar a API (ajuste conforme a doc Billings/Product Links da sua conta).
         */
        'charges_manual_mark_paid_sync' => filter_var(env('CLIENTBASE_CHARGES_MANUAL_MARK_PAID_SYNC', 'true'), FILTER_VALIDATE_BOOL),
        /**
         * POST para baixa manual na tag Billings — atualiza status na listagem e na página pública da fatura.
         * Legado (se primary devolver 404): CLIENTBASE_BILLINGS_MANUAL_MARK_PAID_LEGACY_PATH
         *
         * @see https://api.clientbase.com.br/doc#tag/Billings
         */
        'billings_manual_mark_paid_path' => trim((string) env('CLIENTBASE_BILLINGS_MANUAL_MARK_PAID_PATH', '/v1/billings/{uuid}/receive_in_cash')),
        'billings_manual_mark_paid_legacy_path' => trim((string) env('CLIENTBASE_BILLINGS_MANUAL_MARK_PAID_LEGACY_PATH', '/v1/faturamento/{uuid}/pagamento')),
        'product_links_manual_mark_paid_path' => trim((string) env('CLIENTBASE_PRODUCT_LINKS_MANUAL_MARK_PAID_PATH', '')),
        'billings_manual_mark_paid_payload_extra' => json_decode((string) env('CLIENTBASE_BILLINGS_MANUAL_MARK_PAID_PAYLOAD_EXTRA', '{}'), true) ?: [],
        /** Criar faturas em lote (POST /v3/faturamento/lote). */
        'billings_batch_create_path' => trim((string) env('CLIENTBASE_BILLINGS_BATCH_CREATE_PATH', '/v3/faturamento/lote')),
        'billings_batch_payload_extra' => json_decode((string) env('CLIENTBASE_BILLINGS_BATCH_PAYLOAD_EXTRA', '{}'), true) ?: [],
        'billings_batch_item_payload_extra' => json_decode((string) env('CLIENTBASE_BILLINGS_BATCH_ITEM_PAYLOAD_EXTRA', '{}'), true) ?: [],
        /** Pagamento por cartão de crédito (POST /v1/transações/cartão_de_cobrança). */
        'billings_charge_card_path' => trim((string) env('CLIENTBASE_BILLINGS_CHARGE_CARD_PATH', '/v1/transações/cartão_de_cobrança')),
        'billings_charge_card_payload_extra' => json_decode((string) env('CLIENTBASE_BILLINGS_CHARGE_CARD_PAYLOAD_EXTRA', '{}'), true) ?: [],
        /** Simulador de parcelamento no cartão (GET). */
        'installment_simulator_path' => trim((string) env('CLIENTBASE_INSTALLMENT_SIMULATOR_PATH', '/v1/simulador/parcelamento')),
        /** Cancelar pagamento direto (DELETE /v1/pagamentos/{uuid}/pagamento_direto). */
        'direct_payment_cancel_path_template' => trim((string) env('CLIENTBASE_DIRECT_PAYMENT_CANCEL_PATH_TEMPLATE', '/v1/pagamentos/{uuid}/pagamento_direto')),

        /**
         * Parcelamentos e carnês (GET + JWT MASTER).
         * Por defeito usa a listagem da tag Billings da ClientBase; ajuste o path/query se a sua conta expuser filtros diferentes.
         *
         * @see https://api.clientbase.com.br/doc#tag/Billings
         */
        'remote_installments_path' => trim((string) env('CLIENTBASE_REMOTE_INSTALLMENTS_PATH', '/v3/billings')),
        'remote_installments_query_extra' => json_decode((string) env('CLIENTBASE_REMOTE_INSTALLMENTS_QUERY_EXTRA', '{}'), true) ?: [],
        'remote_carnes_path' => trim((string) env('CLIENTBASE_REMOTE_CARNES_PATH', '/v3/billings')),
        'remote_carnes_query_extra' => json_decode((string) env('CLIENTBASE_REMOTE_CARNES_QUERY_EXTRA', '{}'), true) ?: [],

        'product_links_path' => env('CLIENTBASE_PRODUCT_LINKS_PATH', '/v3/product_links'),
        /** JSON fundido ao corpo (campos exigidos por versão/região da API). */
        'product_links_payload_extra' => json_decode((string) env('CLIENTBASE_PRODUCT_LINKS_PAYLOAD_EXTRA', '{}'), true) ?: [],
        /** Subdomínio do portal Base de Clientes (doc: product_links.subdomain), ex.: meusite */
        'portal_subdomain' => env('CLIENTBASE_PORTAL_SUBDOMAIN'),
        /** Doc mostra send_customer_welcome: true; por defeito false para não duplicar e-mails */
        'send_customer_welcome' => filter_var(env('CLIENTBASE_SEND_CUSTOMER_WELCOME', 'false'), FILTER_VALIDATE_BOOL),
        /**
         * Registo automático na ClientBase (POST /v3/customers, JWT MASTER): cria o contacto «customer» do comerciante
         * Registo público/Google cria apenas COMERCIANTE; CLIENTE/CLIENTE_FINAL são logins de portal criados no CRM.
         * Por defeito true; defina CLIENTBASE_AUTO_REGISTER_SIGNUPS=false para desativar.
         */
        'auto_register_signups' => filter_var(env('CLIENTBASE_AUTO_REGISTER_SIGNUPS', 'true'), FILTER_VALIDATE_BOOL),
        /**
         * POST na ClientBase (customer) para o comerciante no registo/demo. Por defeito segue CLIENTBASE_AUTO_REGISTER_SIGNUPS;
         * defina explicitamente false para desligar só o POST do comerciante mantendo o token MASTER para outras APIs.
         */
        'merchant_customer_post_on_signup' => filter_var(
            env('CLIENTBASE_MERCHANT_CUSTOMER_POST_ON_SIGNUP', env('CLIENTBASE_AUTO_REGISTER_SIGNUPS', 'true')),
            FILTER_VALIDATE_BOOL
        ),
        'registration_api_token' => env('CLIENTBASE_REGISTRATION_API_TOKEN'),
        /** ID do utilizador (ex.: superadmin) cujo JWT do perfil é usado se CLIENTBASE_REGISTRATION_API_TOKEN estiver vazio */
        'registration_merchant_user_id' => env('CLIENTBASE_REGISTRATION_MERCHANT_USER_ID'),
        'registration_customer_group_uuid' => env('CLIENTBASE_REGISTRATION_CUSTOMER_GROUP_UUID'),
        /** Telefone E.164 usado se o utilizador ainda não tiver telefone no perfil (API costuma exigir phone). */
        'registration_default_phone' => env('CLIENTBASE_REGISTRATION_DEFAULT_PHONE', '+5511999999999'),
        /** CPF/CNPJ só dígitos se a API exigir documento e o utilizador ainda não tiver (ex.: registo sem CPF). */
        'registration_default_document' => env('CLIENTBASE_REGISTRATION_DEFAULT_DOCUMENT', '52998224725'),
        /**
         * Contactos CRM (POST /v3/customers ao sincronizar cobranças; PATCH ao editar; DELETE ao remover).
         *
         * @see https://api.clientbase.com.br/doc#tag/Customers
         */
        'customers_path' => trim((string) env('CLIENTBASE_CUSTOMERS_PATH', '/v3/customers')),
        /** Se true, envia POST /v3/customers ao criar um cliente no CRM (quando ainda não existe `clientbase_uuid` e há JWT MASTER). */
        'customers_sync_on_create' => filter_var(env('CLIENTBASE_CUSTOMERS_SYNC_ON_CREATE', 'true'), FILTER_VALIDATE_BOOL),
        /** Se true, envia PATCH na ClientBase ao guardar alterações em «Clientes» quando existir `clientbase_uuid`, e-mail e telefone válidos. */
        'customers_sync_on_update' => filter_var(env('CLIENTBASE_CUSTOMERS_SYNC_ON_UPDATE', 'true'), FILTER_VALIDATE_BOOL),
        /** JSON fundido ao corpo do PATCH (campos extra exigidos pela API). */
        'customers_update_payload_extra' => json_decode((string) env('CLIENTBASE_CUSTOMERS_UPDATE_PAYLOAD_EXTRA', '{}'), true) ?: [],
        /** Se true, envia DELETE na ClientBase ao apagar o registo em «Clientes» quando existir `clientbase_uuid`. */
        'customers_delete_on_destroy' => filter_var(env('CLIENTBASE_CUSTOMERS_DELETE_ON_DESTROY', 'true'), FILTER_VALIDATE_BOOL),
        /** Token enviado no header (doc Base ERP: asaas-access-token) para validar POST do webhook. */
        'webhook_secret' => env('CLIENTBASE_WEBHOOK_SECRET'),
        'webhook_token_header' => env('CLIENTBASE_WEBHOOK_TOKEN_HEADER', 'asaas-access-token'),
        /** Nomes exatos de evento que indicam pagamento liquidado (ajuste conforme o painel ClientBase). */
        'webhook_paid_events' => array_values(array_filter(array_map('trim', explode(',', (string) env('CLIENTBASE_WEBHOOK_PAID_EVENTS', 'billing.paid,BILLING_PAID,PAYMENT_RECEIVED,PAYMENT_CONFIRMED,CHARGE_PAID,PRODUCT_LINK_PAID,BILLING_RECEIVED,BILLING_CONFIRMED'))))),
        /** Substrings seguras para o campo event (evite palavras genéricas como só «RECEIVED»). */
        'webhook_paid_event_substrings' => array_values(array_filter(array_map('trim', explode(',', (string) env('CLIENTBASE_WEBHOOK_PAID_SUBSTRINGS', 'billing.paid,PAYMENT_RECEIVED,BILLING_PAID,BILLING_CONFIRMED,CHARGE_PAID,PRODUCT_LINK_PAID'))))),
        /**
         * Pedido de saque/transferência para conta ou PIX do utilizador (subconta = customer na ClientBase).
         * Defina o path exato indicado na documentação da sua conta (ex.: transferência a partir do saldo do contacto).
         * Se vazio, o saque permanece só no Unnicapay (reserva de saldo + análise manual).
         */
        'withdrawal_path' => env('CLIENTBASE_WITHDRAWAL_PATH'),
        /** JSON opcional fundido ao corpo do POST de saque (campos adicionais exigidos pela API). */
        'withdrawal_payload_extra' => json_decode((string) env('CLIENTBASE_WITHDRAWAL_PAYLOAD_EXTRA', '{}'), true) ?: [],

        /**
         * Catálogo de produtos (tag Products). Sincroniza POST/PATCH ao criar/editar itens em «Produtos».
         *
         * @see https://api.clientbase.com.br/doc#tag/Products
         */
        'products_path' => trim((string) env('CLIENTBASE_PRODUCTS_PATH', '/v3/products')),
        'products_payload_extra' => json_decode((string) env('CLIENTBASE_PRODUCTS_PAYLOAD_EXTRA', '{}'), true) ?: [],
        /** Se true, envia DELETE na ClientBase ao remover o produto local. */
        'products_delete_on_destroy' => filter_var(env('CLIENTBASE_PRODUCTS_DELETE_ON_DESTROY', 'false'), FILTER_VALIDATE_BOOL),

        /**
         * Recorrências / assinaturas (tag Recurrences na documentação).
         * @see https://api.clientbase.com.br/doc#tag/Recurrences
         */
        'recurrences_path' => env('CLIENTBASE_RECURRENCES_PATH'),
        'recurrences_payload_extra' => json_decode((string) env('CLIENTBASE_RECURRENCES_PAYLOAD_EXTRA', '{}'), true) ?: [],
        /** Se true, envia PATCH ao mudar pausar/cancelar/reativar (corpo usa status + recurrences_status_payload_extra). */
        'recurrences_sync_status' => filter_var(env('CLIENTBASE_RECURRENCES_SYNC_STATUS', 'false'), FILTER_VALIDATE_BOOL),
        'recurrences_status_payload_extra' => json_decode((string) env('CLIENTBASE_RECURRENCES_STATUS_PAYLOAD_EXTRA', '{}'), true) ?: [],

        /**
         * Lista de bancos (GET) e contas bancárias do contacto (customer) na ClientBase.
         *
         * @see https://api.clientbase.com.br/doc#tag/Banks/paths/~1v1~1banks/get
         * @see https://api.clientbase.com.br/doc#tag/Bank-Accounts
         */
        'banks_list_path' => trim((string) env('CLIENTBASE_BANKS_PATH', '/v1/banks')),
        'bank_accounts_path' => trim((string) env('CLIENTBASE_BANK_ACCOUNTS_PATH', '/v3/bank_accounts')),
        'bank_accounts_payload_extra' => json_decode((string) env('CLIENTBASE_BANK_ACCOUNTS_PAYLOAD_EXTRA', '{}'), true) ?: [],
        /** Parâmetros extra no GET da listagem (ex.: paginação), fundidos com `customer_uuid`. */
        'bank_accounts_list_query_extra' => json_decode((string) env('CLIENTBASE_BANK_ACCOUNTS_LIST_QUERY_EXTRA', '{}'), true) ?: [],

        /**
         * Contas a pagar (Accounts Payable) — POST/PATCH/DELETE com customer na ClientBase.
         *
         * @see https://api.clientbase.com.br/doc#tag/Accounts-Payable
         */
        'accounts_payable_path' => trim((string) env('CLIENTBASE_ACCOUNTS_PAYABLE_PATH', '/v3/accounts_payable')),
        'accounts_payable_payload_extra' => json_decode((string) env('CLIENTBASE_ACCOUNTS_PAYABLE_PAYLOAD_EXTRA', '{}'), true) ?: [],
        /** Se true, tenta DELETE remoto ao apagar localmente. */
        'accounts_payable_delete_on_destroy' => filter_var(env('CLIENTBASE_ACCOUNTS_PAYABLE_DELETE_ON_DESTROY', 'true'), FILTER_VALIDATE_BOOL),
    ],

];
