<?php

namespace App\Http\Requests;

use App\Models\Inadimplencia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInadimplenciaRequest extends FormRequest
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
        $uid = (int) $this->user()->id;
        $currentId = $this->route('inadimplencia')?->id;

        return [
            'client_id' => [
                'required',
                'integer',
                Rule::exists('clients', 'id')->where(fn ($q) => $q->where('user_id', $uid)),
                Rule::unique('inadimplencias', 'client_id')
                    ->where(fn ($q) => $q->where('user_id', $uid))
                    ->ignore($currentId),
            ],
            'valor_em_atraso' => ['required', 'numeric', 'min:0.01'],
            'dias_em_atraso' => ['required', 'integer', 'min:0'],
            'ultima_cobranca_enviada' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in([Inadimplencia::STATUS_COBRANDO, Inadimplencia::STATUS_NEGATIVADO])],
        ];
    }
}
