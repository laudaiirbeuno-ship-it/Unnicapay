<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileCompanyUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->input('company_faturamento') === '' || $this->input('company_faturamento') === null) {
            $this->merge(['company_faturamento' => null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'company_cnpj' => ['nullable', 'string', 'max:32'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_city' => ['nullable', 'string', 'max:120'],
            'company_state' => ['nullable', 'string', 'max:4'],
            'company_logo' => ['nullable', 'image', 'max:4096'],
            'company_contrato_social' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'company_faturamento' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
        ];
    }
}
