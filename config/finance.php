<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Prazo mínimo antes de enviar o saque à liquidação externa (antifraude)
    |--------------------------------------------------------------------------
    */
    'withdrawal_delay_hours' => (int) env('FINANCE_WITHDRAWAL_DELAY_HOURS', 48),

    /*
    |--------------------------------------------------------------------------
    | Valor acima do qual o score de risco sobe (heurística simples)
    |--------------------------------------------------------------------------
    */
    'withdrawal_high_amount_cents' => (int) env('FINANCE_WITHDRAWAL_HIGH_AMOUNT_CENTS', 5000000),

    /*
    |--------------------------------------------------------------------------
    | Split de pagamento (comissões) — percentuais predefinidos se o utilizador não configurar
    |--------------------------------------------------------------------------
    */
    'default_superadmin_split_percent' => (float) env('FINANCE_DEFAULT_SUPERADMIN_SPLIT_PERCENT', 0),

    'default_admin_revenda_split_percent' => (float) env('FINANCE_DEFAULT_ADMIN_REVENDA_SPLIT_PERCENT', 0),

    /*
    |--------------------------------------------------------------------------
    | Após liquidação, comissões ficam em saldo_pendente e passam a disponível após N horas
    |--------------------------------------------------------------------------
    */
    'split_pending_release_hours' => (int) env('FINANCE_SPLIT_PENDING_RELEASE_HOURS', 48),

    /*
    |--------------------------------------------------------------------------
    | Superadmin da plataforma (opcional). Se vazio, usa o primeiro utilizador SUPERADMIN.
    |--------------------------------------------------------------------------
    */
    'platform_superadmin_user_id' => env('FINANCE_PLATFORM_SUPERADMIN_USER_ID'),

    /*
    |--------------------------------------------------------------------------
    | Sincronização remota (ClientBase) — modo estrito
    |--------------------------------------------------------------------------
    | Quando true (recomendado em produção API-first): editar cobrança para «Pago»
    | ou apagar cobrança falha por completo se a chamada remota falhar (rollback).
    | Quando false: mantém o comportamento anterior (aviso após alteração local).
    */
    'strict_remote_sync' => filter_var(env('FINANCE_STRICT_REMOTE_SYNC', 'true'), FILTER_VALIDATE_BOOL),

];
