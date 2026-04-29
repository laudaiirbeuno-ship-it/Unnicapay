<?php

namespace App\Http\Requests;

use App\Models\Orcamento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrcamentoRequest extends FormRequest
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
            'titulo' => ['required', 'string', 'max:160'],
            'descricao' => ['nullable', 'string'],
            'valor_total' => ['required', 'numeric', 'min:0'],
            'validade' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in([
                Orcamento::STATUS_RASCUNHO,
                Orcamento::STATUS_ENVIADO,
                Orcamento::STATUS_APROVADO,
                Orcamento::STATUS_REJEITADO,
            ])],
        ];
    }
}

