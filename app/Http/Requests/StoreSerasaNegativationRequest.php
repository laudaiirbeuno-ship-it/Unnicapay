<?php

namespace App\Http\Requests;

use App\Models\Charge;
use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSerasaNegativationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessMerchantPainel() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $raw = $this->input('debt_amount');
        if (! is_string($raw) && ! is_numeric($raw)) {
            return;
        }
        $s = str_replace(',', '.', preg_replace('/[^\d,.-]/', '', (string) $raw));
        if ($s !== '' && is_numeric($s)) {
            $this->merge(['debt_amount' => $s]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->where('user_id', $this->user()->id)],
            'contract_reference' => ['required', 'string', 'max:191'],
            'debt_amount' => ['required', 'numeric', 'min:0.01'],
            'debt_description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function clientQualifiesForNegativation(): bool
    {
        $client = Client::query()->whereKey($this->integer('client_id'))->first();
        if ($client === null || $client->user_id !== $this->user()->id) {
            return false;
        }

        $cutoff = now()->subDays(15)->toDateString();

        return $client->charges()
            ->where('user_id', $this->user()->id)
            ->whereIn('status', [Charge::STATUS_PENDENTE, Charge::STATUS_VENCIDO])
            ->whereDate('due_date', '<', $cutoff)
            ->exists();
    }
}
