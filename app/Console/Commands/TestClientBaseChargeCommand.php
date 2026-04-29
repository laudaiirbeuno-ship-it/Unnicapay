<?php

namespace App\Console\Commands;

use App\Models\Charge;
use App\Services\ChargeContaReceberSync;
use App\Models\Client;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Console\Command;

class TestClientBaseChargeCommand extends Command
{
    protected $signature = 'clientbase:test-cobranca
                            {--user=1 : ID do utilizador (tenant) dono da cobrança no Unnicapay}
                            {--amount=10.00 : Valor da cobrança (R$)}';

    protected $description = 'Cria uma cobrança de teste e envia à API ClientBase usando o JWT MASTER (checkout real).';

    public function handle(ClientBaseService $clientBase): int
    {
        $userId = (int) $this->option('user');
        $amount = (float) str_replace(',', '.', (string) $this->option('amount'));

        $user = User::query()->find($userId);
        if ($user === null) {
            $this->error("Utilizador #{$userId} não encontrado.");

            return self::FAILURE;
        }

        if (! $user->canSyncChargesToClientBase()) {
            $this->error('Configure o MASTER (CLIENTBASE_MASTER_API_TOKEN ou superadmin com integração ativa), meios PIX/boleto/cartão no perfil e integração ligada no superadmin quando o token não vier só do .env.');

            return self::FAILURE;
        }

        if ($user->resolvedClientBaseProductUuid() === null) {
            $this->warn('UUID do produto não definido — o pedido seguirá sem billing_items_attributes.product_uuid.');
        }

        if ($user->enabledChargeMethods() === []) {
            $this->error('Ative pelo menos um meio de cobrança (PIX, Boleto ou Cartão) no perfil.');

            return self::FAILURE;
        }

        $client = Client::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'email' => 'clientbase-test-'.$user->id.'@unnicapay.test',
            ],
            [
                'name' => 'Cliente teste API ClientBase',
                'phone' => '+5521987654321',
                'document' => '52998224725',
                'street' => 'Rua do Teste',
                'number' => '100',
                'complement' => '',
                'neighborhood' => 'Centro',
                'city' => 'Rio de Janeiro',
                'state' => 'RJ',
                'zip_code' => '20040020',
            ]
        );

        $paymentMethod = $user->enabledChargeMethods()[0];

        $charge = Charge::query()->create([
            'user_id' => $user->id,
            'client_id' => $client->id,
            'amount' => round($amount, 2),
            'status' => Charge::STATUS_PENDENTE,
            'category' => 'Teste CLI clientbase:test-cobranca',
            'issued_at' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'payment_method' => $paymentMethod,
            'charge_kind' => 'unica',
            'recurrence_frequency' => null,
            'recurrence_total_cycles' => null,
        ]);

        $this->info("Cobrança local criada: #{$charge->id} — {$charge->amount} — cliente #{$client->id}");

        try {
            $clientBase->pushCharge($user, $charge->fresh(['client']));
        } catch (\Throwable $e) {
            ChargeContaReceberSync::sync($charge->fresh(['client']));
            $this->error('Falha ao chamar a API de pagamentos: '.$e->getMessage());

            return self::FAILURE;
        }

        $charge->refresh();

        ChargeContaReceberSync::sync($charge->fresh(['client']));

        $this->newLine();
        $this->info('Integração OK.');
        $this->line('UUID link: '.($charge->clientbase_product_link_uuid ?? '—'));
        $this->line('Checkout: '.($charge->clientbase_checkout_url ?? '—'));

        return self::SUCCESS;
    }
}
