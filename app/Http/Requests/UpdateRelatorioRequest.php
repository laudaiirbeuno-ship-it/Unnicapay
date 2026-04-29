<?php

namespace App\Http\Requests;

use App\Models\Relatorio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRelatorioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('client_id') === '' || $this->input('client_id') === null) {
            $this->merge(['client_id' => null]);
        }
        $this->merge([
            'client_ids' => $this->input('client_ids', []),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $uid = (int) $this->user()->id;
        $codigos = array_keys(Relatorio::codigosTipoComLabel());
        $escopos = array_keys(Relatorio::escoposComLabel());

        return [
            'codigo_tipo' => ['required', 'string', Rule::in($codigos)],
            'escopo' => ['required', 'string', Rule::in($escopos)],
            'client_id' => [
                'nullable',
                'integer',
                Rule::requiredIf(fn () => $this->input('escopo') === Relatorio::ESCOPO_UM_CLIENTE),
                Rule::exists('clients', 'id')->where('user_id', $uid),
            ],
            'client_ids' => ['sometimes', 'array'],
            'client_ids.*' => ['integer', Rule::exists('clients', 'id')->where('user_id', $uid)],
            'periodo_inicio' => ['required', 'date'],
            'periodo_fim' => ['required', 'date', 'after_or_equal:periodo_inicio'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($this->input('escopo') === Relatorio::ESCOPO_GRUPO_CLIENTES) {
                $ids = $this->collect('client_ids')->filter()->map(fn ($v) => (int) $v)->unique()->values()->all();
                if (count($ids) < 1) {
                    $validator->errors()->add('client_ids', 'Selecione pelo menos um cliente para o grupo.');
                }
            }
        });
    }

    /**
     * @return list<int>
     */
    public function groupClientIdsNormalized(): array
    {
        if ($this->input('escopo') !== Relatorio::ESCOPO_GRUPO_CLIENTES) {
            return [];
        }

        return $this->collect('client_ids')->filter()->map(fn ($v) => (int) $v)->unique()->values()->all();
    }
}
