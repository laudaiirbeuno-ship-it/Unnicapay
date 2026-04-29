<?php

namespace App\Console\Commands;

use App\Services\ClientBase\ClientBaseService;
use Illuminate\Console\Command;

/**
 * Chama POST /v1/transactions/{payment_uuid}/reverse na ClientBase (JWT MASTER).
 *
 * @see https://api.clientbase.com.br/doc#tag/Transactions/paths/~1v1~1transactions~1%7Bpayment_uuid%7D~1reverse/post
 */
class ClientBaseReverseTransactionCommand extends Command
{
    protected $signature = 'clientbase:reverse-transacao
                            {payment_uuid : UUID do pagamento na ClientBase}
                            {--json= : Corpo JSON opcional (objeto)}';

    protected $description = 'Estorna/reverte uma transação de pagamento (Transactions → reverse).';

    public function handle(ClientBaseService $clientBase): int
    {
        $uuid = trim((string) $this->argument('payment_uuid'));
        $body = [];
        $raw = $this->option('json');
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (! is_array($decoded)) {
                $this->error('Opção --json deve ser um objeto JSON válido.');

                return self::FAILURE;
            }
            $body = $decoded;
        }

        try {
            $json = $clientBase->reverseTransaction($uuid, $body);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Resposta da ClientBase:');
        $this->line(json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
