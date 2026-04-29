<?php

namespace App\Http\Requests;

use App\Models\Plano;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $has = $this->boolean('has_adhesion_fee');
        $mode = (string) $this->input('first_payment_delay_mode', Plano::FIRST_PAYMENT_DELAY_NONE);
        if (! in_array($mode, [
            Plano::FIRST_PAYMENT_DELAY_NONE,
            Plano::FIRST_PAYMENT_DELAY_30_DAYS,
            Plano::FIRST_PAYMENT_DELAY_CUSTOM,
        ], true)) {
            $mode = Plano::FIRST_PAYMENT_DELAY_NONE;
        }
        $merge = [
            'has_adhesion_fee' => $has,
            'first_payment_delay_mode' => $mode,
        ];
        if (! $has) {
            $merge['adhesion_fee'] = null;
        }
        if ($mode !== Plano::FIRST_PAYMENT_DELAY_CUSTOM) {
            $merge['first_payment_custom_date'] = null;
        }
        $this->merge($merge);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $delayModes = [
            Plano::FIRST_PAYMENT_DELAY_NONE,
            Plano::FIRST_PAYMENT_DELAY_30_DAYS,
            Plano::FIRST_PAYMENT_DELAY_CUSTOM,
        ];

        return [
            'nome' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sku' => [
                'nullable',
                'string',
                'max:120',
                Rule::unique('planos', 'sku')
                    ->ignore($this->route('plano'))
                    ->where('user_id', (int) $this->user()->id),
            ],
            'tipo' => ['required', 'string', Rule::in([
                Plano::TIPO_SEMANAL,
                Plano::TIPO_MENSAL,
                Plano::TIPO_ANUAL,
            ])],
            'valor' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', Rule::in([
                Plano::STATUS_ATIVO,
                Plano::STATUS_INATIVO,
            ])],
            'has_adhesion_fee' => ['sometimes', 'boolean'],
            'adhesion_fee' => ['nullable', 'required_if:has_adhesion_fee,true', 'numeric', 'min:0.01'],
            'first_payment_delay_mode' => ['required', 'string', Rule::in($delayModes)],
            'first_payment_custom_date' => ['nullable', 'required_if:first_payment_delay_mode,'.Plano::FIRST_PAYMENT_DELAY_CUSTOM, 'date'],
            'redirect_after_payment_url' => ['nullable', 'url', 'max:2048'],
        ];
    }
}
