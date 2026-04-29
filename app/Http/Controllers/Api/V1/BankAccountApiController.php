<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\BankAccount;
use App\Services\ClientBase\ClientBaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;

class BankAccountApiController extends Controller
{
    public function __construct(private ClientBaseService $clientBaseService) {}

    /**
     * GET /v1/bancos — Lista bancos disponíveis.
     */
    public function getBanks(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'error' => true,
                'records' => [],
            ], 401);
        }

        if (! filled($user->clientbase_api_token)) {
            return response()->json([
                'error' => true,
                'message' => 'Integração ClientBase não configurada.',
                'records' => [],
            ], 403);
        }

        try {
            $banks = $this->clientBaseService->listBanksCatalog();
        } catch (\Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'records' => [],
            ], 503);
        }

        return response()->json([
            'error' => false,
            'records' => $banks,
        ]);
    }

    /**
     * GET /v1/contas_bancarias — Lista contas bancárias registadas para o utilizador.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'error' => true,
                'records' => [],
            ], 401);
        }

        if (! filled($user->clientbase_api_token)) {
            return response()->json([
                'error' => true,
                'message' => 'Integração ClientBase não configurada.',
                'records' => [],
            ], 403);
        }

        if (! filled($user->clientbase_customer_uuid)) {
            return response()->json([
                'error' => true,
                'message' => 'UUID do contacto não configurado.',
                'records' => [],
            ], 403);
        }

        try {
            $remoteAccounts = $this->clientBaseService->listBankAccountsForUser($user);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'records' => [],
            ], 503);
        }

        // Mescla com registos locais
        $localAccounts = $user->bankAccounts()
            ->latest()
            ->get()
            ->map(static function (BankAccount $a): array {
                return [
                    'id' => $a->id,
                    'uuid' => $a->clientbase_uuid,
                    'bank_code' => $a->bank_code,
                    'agency' => $a->agency,
                    'account' => $a->account,
                    'account_digit' => $a->account_digit,
                    'account_type' => $a->account_type,
                    'pix_key' => $a->pix_key,
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'error' => false,
            'records' => count($localAccounts) > 0 ? $localAccounts : $remoteAccounts,
        ]);
    }

    /**
     * POST /v1/contas_bancarias — Cria nova conta bancária.
     *
     * Payload:
     * {
     *   "bank_uuid": "uuid",
     *   "agency": "1234",
     *   "agency_dv": "0",
     *   "account": "123456",
     *   "account_dv": "7",
     *   "account_type": "checking"
     * }
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'error' => true,
                'message' => 'Não autorizado.',
            ], 401);
        }

        if (! filled($user->clientbase_api_token) || ! $user->integration_clientbase_enabled) {
            return response()->json([
                'error' => true,
                'message' => 'Integração ClientBase não configurada.',
            ], 403);
        }

        if (! filled($user->clientbase_customer_uuid)) {
            return response()->json([
                'error' => true,
                'message' => 'UUID do contacto não configurado.',
            ], 403);
        }

        $validated = $request->validate([
            'bank_uuid' => 'required|string|uuid',
            'agency' => 'required|string|max:16',
            'agency_dv' => 'nullable|string|max:2',
            'account' => 'required|string|max:32',
            'account_dv' => 'required|string|max:4',
            'account_type' => 'required|string|in:checking,savings',
            'holder_name' => 'nullable|string|max:160',
            'holder_document' => 'nullable|string|max:20',
            'pix_key' => 'nullable|string|max:255',
        ]);

        // Converte bank_uuid para bank_code (busca o código do banco pelo UUID)
        $bankCode = $this->resolveBankCodeFromUuid($validated['bank_uuid'], $user);
        if ($bankCode === null) {
            return response()->json([
                'error' => true,
                'message' => 'UUID do banco não encontrado na lista disponível.',
            ], 422);
        }

        // Monta payload para o service
        $createPayload = [
            'bank_code' => $bankCode,
            'agency' => $validated['agency'],
            'account' => $validated['account'],
            'account_digit' => $validated['account_dv'] ?? '',
            'account_type' => $validated['account_type'],
        ];

        if (isset($validated['holder_name']) && $validated['holder_name'] !== '') {
            $createPayload['holder_name'] = $validated['holder_name'];
        }
        if (isset($validated['holder_document']) && $validated['holder_document'] !== '') {
            $createPayload['holder_document'] = $validated['holder_document'];
        }
        if (isset($validated['pix_key']) && $validated['pix_key'] !== '') {
            $createPayload['pix_key'] = $validated['pix_key'];
        }

        try {
            $json = $this->clientBaseService->createBankAccountForUser($user, $createPayload);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => 'Erro ao criar conta: '.$e->getMessage(),
            ], 503);
        }

        $remoteUuid = Arr::get($json, 'record.uuid');
        if (! is_string($remoteUuid) || $remoteUuid === '') {
            $remoteUuid = Arr::get($json, 'uuid');
        }
        $remoteUuid = is_string($remoteUuid) && $remoteUuid !== '' ? $remoteUuid : null;

        // Adiciona registo local
        $created = BankAccount::query()->create([
            'user_id' => $user->id,
            'clientbase_uuid' => $remoteUuid,
            'bank_code' => $bankCode,
            'agency' => $validated['agency'],
            'account' => $validated['account'],
            'account_digit' => $validated['account_dv'] ?? null,
            'account_type' => $validated['account_type'],
            'holder_name' => $validated['holder_name'] ?? null,
            'holder_document' => isset($validated['holder_document']) ? preg_replace('/\D+/', '', (string) $validated['holder_document']) : null,
            'pix_key' => $validated['pix_key'] ?? null,
        ]);

        return response()->json([
            'error' => false,
            'record' => [
                'id' => $created->id,
                'uuid' => $created->clientbase_uuid,
                'bank_code' => $created->bank_code,
                'agency' => $created->agency,
                'account' => $created->account,
                'account_digit' => $created->account_digit,
                'account_type' => $created->account_type,
                'pix_key' => $created->pix_key,
            ],
        ], 201);
    }

    /**
     * DELETE /v1/contas_bancarias/{uuid} — Deleta conta bancária pelo UUID.
     */
    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'error' => true,
                'message' => 'Não autorizado.',
            ], 401);
        }

        if (! filled($user->clientbase_api_token)) {
            return response()->json([
                'error' => true,
                'message' => 'Integração ClientBase não configurada.',
            ], 403);
        }

        $uuid = trim($uuid);
        if ($uuid === '') {
            return response()->json([
                'error' => true,
                'message' => 'UUID inválido.',
            ], 400);
        }

        // Remove do serviço remoto (se existir)
        if (filled($user->clientbase_customer_uuid)) {
            try {
                $this->clientBaseService->deleteBankAccountForUser($user, $uuid);
            } catch (\Throwable $e) {
                return response()->json([
                    'error' => true,
                    'message' => 'Erro ao remover conta: '.$e->getMessage(),
                ], 503);
            }
        }

        // Remove do registo local
        BankAccount::query()
            ->where('user_id', $user->id)
            ->where('clientbase_uuid', $uuid)
            ->delete();

        return response()->json([
            'error' => false,
            'message' => 'Conta removida com sucesso.',
        ]);
    }

    /**
     * Resolve bank_code partir do bank_uuid (procura na lista de bancos).
     */
    private function resolveBankCodeFromUuid(string $bankUuid, \App\Models\User $user): ?string
    {
        try {
            $banks = $this->clientBaseService->listBanksCatalog();
        } catch (\Throwable) {
            return null;
        }

        foreach ($banks as $bank) {
            $uuid = data_get($bank, 'uuid');
            if (is_scalar($uuid) && (string) $uuid === $bankUuid) {
                $code = data_get($bank, 'code') ?? data_get($bank, 'bank_code') ?? data_get($bank, 'id');
                return is_scalar($code) ? (string) $code : null;
            }
        }

        return null;
    }
}
