<?php

namespace App\Http\Requests;

use App\Models\Charge;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContaReceberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'descricao' => ['required', 'string', 'max:255'],
            'valor' => ['required', 'numeric', 'min:0.01'],
            'data_vencimento' => ['required', 'date'],
            'status' => ['required', 'string', Rule::in([
                Charge::STATUS_PAGO,
                Charge::STATUS_PENDENTE,
                Charge::STATUS_VENCIDO,
            ])],
            'forma_pagamento' => ['nullable', 'string', Rule::in(['PIX', 'Boleto', 'Cartão'])],
            'data_pagamento' => ['nullable', 'date'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('valor')) {
            $v = $this->input('valor');
            if (is_string($v)) {
                $t = trim($v);
                $t = str_replace(['R$', ' '], '', $t);
                if (preg_match('/^\d{1,3}(\.\d{3})*,\d+$/', $t)) {
                    $this->merge(['valor' => (float) str_replace(['.', ','], ['', '.'], $t)]);
                } elseif (preg_match('/^\d+,\d+$/', $t)) {
                    $this->merge(['valor' => (float) str_replace(',', '.', $t)]);
                } elseif (is_numeric($t)) {
                    $this->merge(['valor' => (float) $t]);
                }
            }
        }
    }
}
