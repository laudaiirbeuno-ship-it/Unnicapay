<?php

namespace App\Services\ClientBase;

use App\Models\Saque;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

/**
 * Saques para conta bancária / PIX do utilizador, alinhados ao modelo ClientBase:
 *
 * - A plataforma Unnicapay usa um único JWT MASTER na API.
 * - Cada utilizador tem um contacto (customer) na ClientBase (`users.clientbase_customer_uuid`),
 *   onde o financeiro das cobranças fica segregado por negócio (metadata / subconta lógica).
 * - O saque é sempre do titular da carteira (user_id do pedido = utilizador autenticado).
 * - Representa a transferência desse saldo interno para o destino indicado (chave PIX, etc.).
 *
 * O caminho HTTP é configurável (`CLIENTBASE_WITHDRAWAL_PATH`): ajuste ao endpoint exato da sua
 * versão da API (ex.: transferência, pedido de saque). O corpo enviado inclui `customer_uuid`,
 * `amount`, `destination` e metadata para reconciliação no Unnicapay.
 */
final class ClientBaseWithdrawalService
{
    public function __construct(
        private readonly ClientBaseService $clientBase
    ) {}

    /**
     * Se `withdrawal_path` estiver definido, envia o pedido à ClientBase com o JWT MASTER.
     * Caso contrário, o saque fica apenas como solicitação interna (processamento manual).
     *
     * @return array{dispatched: bool, reference: ?string, response: ?array<string, mixed>}
     */
    public function dispatchIfConfigured(Saque $saque, User $user): array
    {
        if ((int) $saque->user_id !== (int) $user->id) {
            throw new \RuntimeException('O pedido de saque não pertence a este utilizador.');
        }

        $path = config('services.clientbase.withdrawal_path');
        if ($path === null || trim((string) $path) === '') {
            return ['dispatched' => false, 'reference' => null, 'response' => null];
        }

        $customerUuid = trim((string) ($user->clientbase_customer_uuid ?? ''));
        if ($customerUuid === '') {
            throw new \RuntimeException(
                'Este utilizador ainda não tem vínculo com a integração (UUID do contacto). '
                .'É necessário para solicitar saque automático — confirme o registo ou contacte o suporte.'
            );
        }

        $path = '/'.ltrim((string) $path, '/');
        $payload = [
            'amount' => round((float) $saque->valor, 2),
            'customer_uuid' => $customerUuid,
            'destination' => $saque->destino,
            'metadata' => [
                'source' => 'unnicapay',
                'unnicapay_saque_id' => (string) $saque->id,
                'unnicapay_user_id' => (string) $user->id,
            ],
        ];

        $extra = config('services.clientbase.withdrawal_payload_extra');
        if (is_array($extra) && $extra !== []) {
            $payload = array_replace_recursive($payload, $extra);
        }

        try {
            $json = $this->clientBase->postAsMasterSuccessful($path, $payload);
        } catch (\Throwable $e) {
            Log::error('ClientBase: falha ao solicitar saque via API.', [
                'saque_id' => $saque->id,
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }

        $ref = Arr::get($json, 'record.uuid');
        if (! is_string($ref) || $ref === '') {
            $ref = Arr::get($json, 'record.id');
        }
        if (! is_string($ref) || $ref === '') {
            $ref = Arr::get($json, 'uuid');
        }
        $ref = is_string($ref) && $ref !== '' ? $ref : null;

        return [
            'dispatched' => true,
            'reference' => $ref,
            'response' => is_array($json) ? $json : null,
        ];
    }
}
