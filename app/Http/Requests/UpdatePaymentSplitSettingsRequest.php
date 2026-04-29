<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentSplitSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $u = $this->user();

        return $u !== null && ($u->isSuperAdmin() || $u->isAdminRevenda());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'split_commission_mode' => ['required', 'string', Rule::in(['percent', 'fixed'])],
            'split_commission_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'split_commission_fixed' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
        ];
    }
}
