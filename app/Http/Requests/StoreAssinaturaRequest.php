<?php

namespace App\Http\Requests;

use App\Models\Plano;
use App\Models\Subscription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssinaturaRequest extends FormRequest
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
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'plano_id' => [
                'required',
                'integer',
                Rule::exists('planos', 'id')->where(function ($q) {
                    $q->where('user_id', $this->user()->id)->where('status', Plano::STATUS_ATIVO);
                }),
            ],
            'next_charge_date' => ['required', 'date'],
            'total_cycles' => ['nullable', 'integer', 'min:1', 'max:240'],
            'status' => ['nullable', 'string', Rule::in([
                Subscription::STATUS_ATIVA,
                Subscription::STATUS_PAUSADA,
                Subscription::STATUS_CANCELADA,
            ])],
        ];
    }
}
