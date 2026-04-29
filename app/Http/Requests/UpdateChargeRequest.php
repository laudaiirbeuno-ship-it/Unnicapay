<?php

namespace App\Http\Requests;

use App\Models\Charge;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateChargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $moneyFields = ['amount', 'first_amount', 'fine_percent', 'interest_percent_month', 'on_time_discount_percent'];
        $merge = [];
        foreach ($moneyFields as $field) {
            if ($this->has($field)) {
                $v = $this->input($field);
                if (is_string($v)) {
                    $t = trim($v);
                    $t = str_replace(['R$', ' '], '', $t);
                    if (preg_match('/^\d{1,3}(\.\d{3})*,\d+$/', $t)) {
                        $merge[$field] = (float) str_replace(['.', ','], ['', '.'], $t);
                    } elseif (preg_match('/^\d+,\d+$/', $t)) {
                        $merge[$field] = (float) str_replace(',', '.', $t);
                    } elseif (is_numeric($t)) {
                        $merge[$field] = (float) $t;
                    }
                }
            }
        }
        if ($merge !== []) {
            $this->merge($merge);
        }

        $hasAdhesion = $this->has('charge_has_adhesion_fee') ? $this->boolean('charge_has_adhesion_fee') : null;
        if ($hasAdhesion === null) {
            $fa = $merge['first_amount'] ?? $this->input('first_amount');
            $hasAdhesion = $fa !== null && $fa !== '' && is_numeric((string) $fa) && (float) $fa > 0;
        }
        $merge['charge_has_adhesion_fee'] = (bool) $hasAdhesion;
        if (! $merge['charge_has_adhesion_fee']) {
            $merge['first_amount'] = null;
        }

        $kind = $this->input('charge_kind', 'unica');
        $merge = array_merge($merge, [
            'charge_kind' => $kind,
            'serasa_negativation_enabled' => $this->boolean('serasa_negativation_enabled'),
            'enable_customer_select_quantity' => $this->boolean('enable_customer_select_quantity'),
            'send_customer_welcome' => $this->boolean('send_customer_welcome'),
            'prorated_charge' => $this->boolean('prorated_charge'),
        ]);
        if (in_array($kind, ['parcelamento', 'carne'], true) && $this->input('recurrence_frequency') === null) {
            $merge['recurrence_frequency'] = 'monthly';
        }

        $recurrentKinds = ['recorrente', 'parcelamento', 'carne', 'crediario'];
        if (in_array($kind, $recurrentKinds, true)) {
            $delay = (string) $this->input('first_payment_delay_mode', Charge::FIRST_PAYMENT_DELAY_NONE);
            if (! in_array($delay, [
                Charge::FIRST_PAYMENT_DELAY_NONE,
                Charge::FIRST_PAYMENT_DELAY_30_DAYS,
                Charge::FIRST_PAYMENT_DELAY_CUSTOM,
            ], true)) {
                $delay = Charge::FIRST_PAYMENT_DELAY_NONE;
            }
            $merge['first_payment_delay_mode'] = $delay;
            if ($delay === Charge::FIRST_PAYMENT_DELAY_30_DAYS) {
                $issued = $this->input('issued_at');
                if (is_string($issued) && $issued !== '') {
                    try {
                        $merge['due_date'] = CarbonImmutable::parse($issued)->addDays(30)->toDateString();
                    } catch (\Throwable) {
                    }
                }
            } elseif ($delay === Charge::FIRST_PAYMENT_DELAY_CUSTOM) {
                $custom = $this->input('first_payment_custom_date');
                if (is_string($custom) && $custom !== '') {
                    $merge['due_date'] = $custom;
                    $merge['first_payment_custom_date'] = $custom;
                }
            } else {
                $merge['first_payment_custom_date'] = null;
            }
        } else {
            $merge['first_payment_delay_mode'] = null;
            $merge['first_payment_custom_date'] = null;
        }

        $this->merge($merge);
    }
    public function withValidator($validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $v): void {
            $kind = (string) $this->input('charge_kind', '');
            $cycles = (int) $this->input('recurrence_total_cycles', 0);
            if (in_array($kind, ['parcelamento', 'carne'], true) && $cycles < 2) {
                $v->errors()->add('recurrence_total_cycles', 'Informe pelo menos 2 parcelas.');
            }
            $recurrentKinds = ['recorrente', 'parcelamento', 'carne', 'crediario'];
            if (in_array($kind, $recurrentKinds, true)
                && (string) $this->input('first_payment_delay_mode') === Charge::FIRST_PAYMENT_DELAY_CUSTOM
                && blank($this->input('first_payment_custom_date'))) {
                $v->errors()->add('first_payment_custom_date', 'Informe a data da primeira mensalidade.');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $methods = $this->user()?->enabledChargeMethods() ?? ['PIX', 'Boleto', 'Cartão', 'TED', 'BolePix', 'Cliente escolhe'];
        $chargeTypes = $this->user()?->enabledChargeTypes() ?? ['unica', 'recorrente', 'parcelamento', 'carne', 'link_pagamento', 'crediario'];

        $uid = (int) ($this->user()?->id ?? 0);

        return [
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->where('user_id', $uid)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'charge_has_adhesion_fee' => ['sometimes', 'boolean'],
            'first_amount' => ['nullable', 'required_if:charge_has_adhesion_fee,true', 'numeric', 'min:0.01'],
            'status' => ['required', 'string', Rule::in([
                Charge::STATUS_PAGO,
                Charge::STATUS_PENDENTE,
                Charge::STATUS_VENCIDO,
                'active', 'pending', 'expired'
            ])],
            'category' => ['nullable', 'string', 'max:64'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'issued_at' => ['required', 'date'],
            'due_date' => ['required', 'date'],
            'paid_at' => ['nullable', 'date'],
            'payment_method' => ['required', 'string', Rule::in($methods)],
            'charge_kind' => ['required', 'string', Rule::in($chargeTypes)],
            'recurrence_frequency' => ['required_if:charge_kind,recorrente', 'nullable', 'string', Rule::in(['monthly', 'quarterly', 'yearly'])],
            'recurrence_total_cycles' => [
                \Illuminate\Validation\Rule::requiredIf(fn () => in_array($this->input('charge_kind'), ['recorrente', 'parcelamento', 'carne'], true)),
                'nullable',
                'integer',
                'min:1',
                'max:240',
            ],
            'fine_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'interest_percent_month' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'on_time_discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'serasa_negativation_enabled' => ['boolean'],
            'serasa_negativation_after_days' => ['nullable', 'integer', 'min:1', 'max:180'],
            'send_customer_welcome' => ['boolean'],
            'interest_policy' => ['nullable', 'string', Rule::in(['no_interest', 'market', 'custom'])],
            'discount_policy' => ['nullable', 'string', Rule::in(['no_discount', 'tiers'])],
            'bonus_policy' => ['nullable', 'string', Rule::in(['no_bonus', 'fixed', 'percentage'])],
            'nfse_policy' => ['nullable', 'string', Rule::in(['no_nfse', 'automatic', 'manual'])],
            'billing_description' => ['nullable', 'string', 'max:500'],
            'message' => ['nullable', 'string', 'max:1000'],
            'first_payment_delay_mode' => ['nullable', 'string', Rule::in([
                Charge::FIRST_PAYMENT_DELAY_NONE,
                Charge::FIRST_PAYMENT_DELAY_30_DAYS,
                Charge::FIRST_PAYMENT_DELAY_CUSTOM,
            ])],
            'first_payment_custom_date' => ['nullable', 'date'],
            'custom_output_url' => ['nullable', 'url', 'max:2048'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'enable_customer_select_quantity' => ['boolean'],
            'quantity_default' => ['nullable', 'integer', 'min:1'],
            'tags' => ['nullable', 'string', 'max:255'],
            'subdomain' => ['nullable', 'string', 'max:64'],
            'cupom' => ['nullable', 'string', 'max:64'],
            'limit_days_for_payment' => ['nullable', 'integer', 'min:1', 'max:365'],
            'due_day' => ['nullable', 'integer', 'min:1', 'max:31'],
            'due_type' => ['nullable', 'string', Rule::in(['immediate_charge', 'immediate_charge_and_specified_charge', 'due_day'])],
            'prorated_charge' => ['boolean'],
        ];
    }
}
