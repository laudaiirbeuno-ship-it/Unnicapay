<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfileIntegrationsUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $patch = [];
        foreach ([
            'google_oauth_enabled',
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
            'notify_charge_whatsapp',
            'notify_charge_sms',
            'notify_charge_email',
            'restore_collection_defaults',
        ] as $field) {
            if ($this->has($field)) {
                $patch[$field] = $this->boolean($field);
            }
        }
        if ($patch !== []) {
            $this->merge($patch);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'gemini_api_key' => ['sometimes', 'nullable', 'string', 'max:500'],
            'smsmarket_api_key' => ['sometimes', 'nullable', 'string', 'max:500'],
            'smsmarket_sender' => ['sometimes', 'nullable', 'string', 'max:32'],

            'smtp_host' => ['sometimes', 'nullable', 'string', 'max:255'],
            'smtp_port' => ['sometimes', 'nullable', 'integer', 'between:1,65535'],
            'smtp_encryption' => ['sometimes', 'nullable', 'string', 'in:tls,ssl,starttls,none'],
            'smtp_username' => ['sometimes', 'nullable', 'string', 'max:255'],
            'smtp_password' => ['sometimes', 'nullable', 'string', 'max:500'],
            'smtp_from_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'smtp_from_name' => ['sometimes', 'nullable', 'string', 'max:255'],

            'google_oauth_enabled' => ['sometimes', 'boolean'],
            'google_client_id' => ['sometimes', 'nullable', 'string', 'max:500'],
            'google_client_secret' => ['sometimes', 'nullable', 'string', 'max:500'],
            'whatsapp_session_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'allow_payment_pix' => ['sometimes', 'boolean'],
            'allow_payment_cartao' => ['sometimes', 'boolean'],
            'allow_payment_boleto' => ['sometimes', 'boolean'],
            'allow_payment_ted' => ['sometimes', 'boolean'],
            'allow_payment_cliente_escolhe' => ['sometimes', 'boolean'],
            'allow_payment_bolepix' => ['sometimes', 'boolean'],
            'allow_charge_type_unica' => ['sometimes', 'boolean'],
            'allow_charge_type_recorrente' => ['sometimes', 'boolean'],
            'allow_charge_type_parcelamento' => ['sometimes', 'boolean'],
            'allow_charge_type_carne' => ['sometimes', 'boolean'],
            'allow_charge_type_link_pagamento' => ['sometimes', 'boolean'],
            'allow_charge_type_crediario' => ['sometimes', 'boolean'],
            'collection_sequence' => ['sometimes', 'string', 'in:agressiva,moderada,amigavel'],
            'collection_message_1' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'collection_message_2' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'collection_message_3' => ['sometimes', 'nullable', 'string', 'max:2000'],

            'notify_charge_whatsapp' => ['sometimes', 'boolean'],
            'notify_charge_sms' => ['sometimes', 'boolean'],
            'notify_charge_email' => ['sometimes', 'boolean'],
            'restore_collection_defaults' => ['sometimes', 'boolean'],

            'return_tab' => ['nullable', 'string', 'in:integracoes,meios-cobranca,regua-cobrancas,canais-notificacao'],
        ];

        $rules['clientbase_api_token'] = ['sometimes', 'nullable', 'string', 'max:60000'];
        $rules['integration_clientbase_enabled'] = ['sometimes', 'boolean'];

        return $rules;
    }
}

