<?php

namespace App\Http\Requests;

use App\Models\ContaPagar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContaPagarRequest extends FormRequest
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
            'fornecedor' => ['required', 'string', 'max:160'],
            'document_number' => ['nullable', 'string', 'max:64'],
            'supplier_document' => ['nullable', 'string', 'max:20'],
            'descricao' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'valor' => ['required', 'numeric', 'min:0.01'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'interest_amount' => ['nullable', 'numeric', 'min:0'],
            'data_vencimento' => ['required', 'date'],
            'status' => ['required', 'string', Rule::in([
                ContaPagar::STATUS_PAGO,
                ContaPagar::STATUS_PENDENTE,
                ContaPagar::STATUS_VENCIDO,
            ])],
            'data_pagamento' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string', 'max:40', Rule::in([
                'PIX', 'TED', 'DOC', 'Boleto', 'Cartão', 'Dinheiro', 'Outro',
            ])],
            'categoria' => ['required', 'string', Rule::in([
                ContaPagar::CAT_SERVICO,
                ContaPagar::CAT_PRODUTO,
                ContaPagar::CAT_OUTRO,
            ])],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('payment_method') === '') {
            $this->merge(['payment_method' => null]);
        }

        if ($this->has('supplier_document') && is_string($this->input('supplier_document'))) {
            $d = preg_replace('/\D+/', '', $this->input('supplier_document'));
            $this->merge(['supplier_document' => $d !== '' ? $d : null]);
        }

        $moneyFields = ['valor', 'discount_amount', 'interest_amount'];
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
    }
}
