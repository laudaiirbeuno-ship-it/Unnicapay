<?php

namespace App\Actions\Clients;

use App\Exceptions\FinancialServiceUnavailableException;
use App\Models\Client;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Cria cliente CRM (contacto) do comerciante + utilizador de portal, e sincroniza POST /v3/customers na ClientBase quando configurado.
 */
final class CreateMerchantCrmClientAction
{
    public function __construct(
        private readonly ClientBaseService $clientBase,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validado (StoreClienteRequest): name, document, phone, email, address fields, role_id, portal_email, password, password_confirmation
     * @return array{client: Client, sync_error: ?string}
     */
    public function execute(User $owner, array $data, bool $abortOnRemoteSyncFailure = false): array
    {
        $clientPayload = collect($data)
            ->only([
                'name',
                'document',
                'phone',
                'email',
                'street',
                'number',
                'complement',
                'neighborhood',
                'city',
                'state',
                'zip_code',
            ])
            ->all();

        $roleId = (int) $data['role_id'];
        $portalEmail = (string) $data['portal_email'];
        $password = (string) $data['password'];

        $client = DB::transaction(function () use ($owner, $clientPayload, $roleId, $portalEmail, $password): Client {
            $portalUser = User::query()->create([
                'name' => $clientPayload['name'],
                'email' => $portalEmail,
                'password' => Hash::make($password),
                'role_id' => $roleId,
                'managed_by_user_id' => $owner->id,
                'email_verified_at' => now(),
            ]);

            return $owner->clients()->create(array_merge($clientPayload, [
                'portal_user_id' => $portalUser->id,
            ]));
        });

        if (! $this->shouldPostCustomerToClientBase()) {
            return ['client' => $client->fresh(), 'sync_error' => null];
        }

        try {
            $this->clientBase->createCustomerRecordIfMissing($owner->fresh(), $client->fresh());
            $client->refresh();

            if (! filled($client->clientbase_uuid)) {
                throw new \RuntimeException('A API remota não devolveu o identificador do contacto (UUID).');
            }
        } catch (\Throwable $e) {
            if ($abortOnRemoteSyncFailure) {
                report($e);
                $this->deleteLocalClientAndPortalUser($client);

                throw new FinancialServiceUnavailableException(
                    'Não foi possível criar o contacto na API de pagamentos: '.$e->getMessage(),
                    $e
                );
            }

            return [
                'client' => $client->fresh(),
                'sync_error' => $e->getMessage(),
            ];
        }

        return ['client' => $client->fresh(), 'sync_error' => null];
    }

    private function shouldPostCustomerToClientBase(): bool
    {
        if (! filter_var(config('services.clientbase.customers_sync_on_create', true), FILTER_VALIDATE_BOOL)) {
            return false;
        }

        $rawPath = trim((string) config('services.clientbase.customers_path', '/v3/customers'));
        $token = trim((string) ($this->merchant->clientbase_api_token ?? ''));

        return $rawPath !== '' && $token !== '';
    }

    private function deleteLocalClientAndPortalUser(Client $client): void
    {
        DB::transaction(function () use ($client): void {
            $portalUserId = $client->portal_user_id;
            $client->delete();
            if ($portalUserId !== null) {
                User::query()->whereKey($portalUserId)->delete();
            }
        });
    }
}
