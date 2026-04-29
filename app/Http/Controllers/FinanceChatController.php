<?php

namespace App\Http\Controllers;

use App\Services\FinanceSnapshotService;
use App\Services\GeminiFinanceAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceChatController extends Controller
{
    public function __construct(
        private readonly FinanceSnapshotService $snapshotService,
        private readonly GeminiFinanceAssistantService $assistantService
    ) {}

    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:1500'],
            'history' => ['nullable', 'array', 'max:8'],
            'history.*.role' => ['required_with:history', 'string', 'in:user,assistant'],
            'history.*.text' => ['required_with:history', 'string', 'max:1500'],
        ]);

        $user = $request->user();

        if ($user->isAdminRevenda()) {
            return response()->json([
                'error' => 'O assistente financeiro está disponível para contas de comerciante. Utilize «Comerciantes» para gerir a rede.',
            ], 403);
        }

        $snapshot = $this->snapshotService->buildFor($user);
        $history = $validated['history'] ?? [];

        $answer = $this->assistantService->answer(
            $user,
            (string) $validated['message'],
            $snapshot,
            $history
        );

        if ($answer === null) {
            $inad = (float) data_get($snapshot, 'amounts_brl.inadimplencia_total', 0);
            $pend = (float) data_get($snapshot, 'amounts_brl.contas_a_receber_abertas', 0);
            $saldoMes = (float) data_get($snapshot, 'amounts_brl.saldo_mes', 0);
            $answer = 'No momento não consegui usar a IA externa. '
                .'Resumo rápido: inadimplência total em aberto de R$ '.number_format($inad, 2, ',', '.')
                .', contas a receber abertas de R$ '.number_format($pend, 2, ',', '.')
                .' e saldo do mês de R$ '.number_format($saldoMes, 2, ',', '.').'.';
        }

        return response()->json([
            'reply' => $answer,
            'snapshot' => $snapshot,
        ]);
    }
}

