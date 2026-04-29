<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProfileBankAccountRequest extends FormRequest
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
            'bank_code' => ['required', 'string', 'max:32'],
            'agency' => ['required', 'string', 'max:16'],
            'account' => ['required', 'string', 'max:32'],
            'account_digit' => ['nullable', 'string', 'max:4'],
            'account_type' => ['required', 'string', Rule::in(['corrente', 'poupanca'])],
            'holder_name' => ['nullable', 'string', 'max:160'],
            'holder_document' => ['nullable', 'string', 'max:20'],
            'pix_key' => ['nullable', 'string', 'max:255'],
        ];
    }
}
