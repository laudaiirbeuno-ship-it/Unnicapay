<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nullableStrings = ['street', 'number', 'complement', 'neighborhood', 'city', 'zip_code'];
        $merge = [];
        foreach ($nullableStrings as $key) {
            if ($this->has($key) && $this->input($key) === '') {
                $merge[$key] = null;
            }
        }
        if ($this->has('state')) {
            $s = trim((string) $this->input('state', ''));
            $merge['state'] = $s === '' ? null : strtoupper($s);
        }
        if ($this->has('portal_email')) {
            $merge['portal_email'] = strtolower(trim((string) $this->input('portal_email', '')));
        }
        if ($this->has('phone')) {
            $merge['phone'] = $this->sanitizePhone($this->input('phone'));
        }
        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'document' => ['nullable', 'string', 'max:32'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'street' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:32'],
            'complement' => ['nullable', 'string', 'max:128'],
            'neighborhood' => ['nullable', 'string', 'max:128'],
            'city' => ['nullable', 'string', 'max:128'],
            'state' => ['nullable', 'string', 'size:2', 'regex:/^[A-Z]{2}$/'],
            'zip_code' => ['nullable', 'string', 'max:16'],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->whereIn(
                    'name',
                    Role::portalRoleNamesAssignableBy($this->user())
                ),
            ],
            'portal_email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(10)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'document' => 'CPF/CNPJ',
            'phone' => 'WhatsApp',
            'email' => 'e-mail',
            'street' => 'logradouro',
            'number' => 'número',
            'complement' => 'complemento',
            'neighborhood' => 'bairro',
            'city' => 'cidade',
            'state' => 'UF',
            'zip_code' => 'CEP',
            'role_id' => 'grupo de permissão',
            'portal_email' => 'e-mail de login',
            'password' => 'palavra-passe',
        ];
    }

    private function sanitizePhone(mixed $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);
        if ($digits === null || $digits === '') {
            return null;
        }

        return $digits;
    }
}
