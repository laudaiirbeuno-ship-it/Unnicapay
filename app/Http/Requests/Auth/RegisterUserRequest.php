<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public static function isClientBaseRegistrationRequired(): bool
    {
        return ClientBaseService::registrationSyncReady();
    }

    public function clientBaseFieldsRequired(): bool
    {
        return self::isClientBaseRegistrationRequired();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('document') && is_string($this->input('document')) && $this->input('document') !== '') {
            $this->merge([
                'document' => preg_replace('/\D+/', '', $this->input('document')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $cb = $this->clientBaseFieldsRequired();

        $phoneRules = $cb
            ? ['required', 'string', 'max:32', $this->phoneRule($cb)]
            : ['nullable', 'string', 'max:32', $this->phoneRule($cb)];

        $documentRules = $cb
            ? ['required', 'string', 'max:32', $this->documentRule($cb)]
            : ['nullable', 'string', 'max:32', $this->documentRule($cb)];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Password::defaults()],
            'phone' => $phoneRules,
            'document' => $documentRules,
        ];
    }

    /**
     * @return \Closure(string, string, \Closure): void
     */
    private function phoneRule(bool $clientBaseRequired): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($clientBaseRequired): void {
            if (! $clientBaseRequired && ($value === null || trim((string) $value) === '')) {
                return;
            }
            $digits = preg_replace('/\D+/', '', (string) $value) ?? '';
            if (strlen($digits) < 10) {
                $fail('Indique um telefone válido com DDD (ex.: 11 98765-4321).');
            }
        };
    }

    /**
     * @return \Closure(string, string, \Closure): void
     */
    private function documentRule(bool $clientBaseRequired): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($clientBaseRequired): void {
            if (! $clientBaseRequired && ($value === null || (string) $value === '')) {
                return;
            }
            $d = (string) $value;
            $len = strlen($d);
            if (! in_array($len, [11, 14], true)) {
                $fail('Indique um CPF (11 dígitos) ou CNPJ (14 dígitos), sem letras.');
            }
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'O telefone é obrigatório para sincronizar com a integração.',
            'document.required' => 'O CPF ou CNPJ é obrigatório para sincronizar com a integração.',
        ];
    }
}
