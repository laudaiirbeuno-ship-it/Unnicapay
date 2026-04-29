<?php

namespace App\Http\Requests;

use App\Models\BankAccount;
use App\Models\WalletBalance;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSaqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->canOperateOwnFinancialWallet();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'valor' => [
                'required',
                'numeric',
                'min:1',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $v = round((float) $value, 2);
                    $w = WalletBalance::query()->where('user_id', $this->user()->id)->first();
                    $avail = $w !== null ? round((float) $w->available_balance, 2) : 0.0;
                    if ($v > $avail) {
                        $fail('Saldo disponível insuficiente para este saque.');
                    }
                },
            ],
            'bank_account_id' => [
                'required',
                'integer',
                Rule::exists(BankAccount::class, 'id')->where('user_id', $this->user()->id),
            ],
            'client_request_id' => [
                'nullable',
                'string',
                'max:64',
                Rule::unique('saques', 'client_request_id')->where(
                    fn ($q) => $q->where('user_id', $this->user()->id)
                ),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $path = config('services.clientbase.withdrawal_path');
            if ($path === null || trim((string) $path) === '') {
                return;
            }
            $uuid = trim((string) ($this->user()->clientbase_customer_uuid ?? ''));
            if ($uuid === '') {
                $v->errors()->add(
                    'bank_account_id',
                    'Para saque automático é necessário que o seu perfil esteja associado ao sistema de pagamentos. Aguarde ou contacte o suporte.'
                );

                return;
            }
            $id = (int) $this->input('bank_account_id');
            $acc = BankAccount::query()->where('user_id', $this->user()->id)->whereKey($id)->first();
            if ($acc === null || trim((string) ($acc->pix_key ?? '')) === '') {
                $v->errors()->add(
                    'bank_account_id',
                    'A conta selecionada precisa de uma chave PIX registada em Perfil → Contas bancárias.'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'valor' => 'valor',
            'bank_account_id' => 'conta para recebimento',
        ];
    }
}
