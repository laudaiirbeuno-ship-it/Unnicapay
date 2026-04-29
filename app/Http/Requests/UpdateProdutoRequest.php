<?php

namespace App\Http\Requests;

use App\Models\Produto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProdutoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $has = $this->boolean('has_adhesion_fee');
        $mode = (string) $this->input('first_payment_delay_mode', Produto::FIRST_PAYMENT_DELAY_NONE);
        if (! in_array($mode, [
            Produto::FIRST_PAYMENT_DELAY_NONE,
            Produto::FIRST_PAYMENT_DELAY_30_DAYS,
            Produto::FIRST_PAYMENT_DELAY_CUSTOM,
        ], true)) {
            $mode = Produto::FIRST_PAYMENT_DELAY_NONE;
        }
        $merge = [
            'has_adhesion_fee' => $has,
            'first_payment_delay_mode' => $mode,
        ];
        if (! $has) {
            $merge['adhesion_fee'] = null;
        }
        if ($mode !== Produto::FIRST_PAYMENT_DELAY_CUSTOM) {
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
            Produto::FIRST_PAYMENT_DELAY_NONE,
            Produto::FIRST_PAYMENT_DELAY_30_DAYS,
            Produto::FIRST_PAYMENT_DELAY_CUSTOM,
        ];

        return [
            'nome' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sku' => [
                'nullable',
                'string',
                'max:120',
                Rule::unique('produtos', 'sku')
                    ->ignore($this->route('produto'))
                    ->where('user_id', (int) $this->user()->id),
            ],
            'tipo' => ['required', 'string', Rule::in([
                Produto::TIPO_SEMANAL,
                Produto::TIPO_MENSAL,
                Produto::TIPO_ANUAL,
            ])],
            'valor' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', Rule::in([
                Produto::STATUS_ATIVO,
                Produto::STATUS_INATIVO,
            ])],
            'has_adhesion_fee' => ['sometimes', 'boolean'],
            'adhesion_fee' => ['nullable', 'required_if:has_adhesion_fee,true', 'numeric', 'min:0.01'],
            'first_payment_delay_mode' => ['required', 'string', Rule::in($delayModes)],
            'first_payment_custom_date' => ['nullable', 'required_if:first_payment_delay_mode,'.Produto::FIRST_PAYMENT_DELAY_CUSTOM, 'date'],
            'redirect_after_payment_url' => ['nullable', 'url', 'max:2048'],
        ];
    }
}
