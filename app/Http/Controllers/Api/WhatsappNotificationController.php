<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WppconnectClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WhatsappNotificationController extends Controller
{
    public function __construct(
        private readonly WppconnectClient $wppconnectClient
    ) {
    }

    /**
     * Endpoint para notificacoes transacionais via WhatsApp.
     *
     * Payload:
     * - phone: numero completo com DDI e DDD (apenas digitos).
     * - message: texto da mensagem.
     *
     * @throws ValidationException
     */
    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $result = $this->wppconnectClient->sendText($data['phone'], $data['message']);

        return response()->json([
            'ok' => true,
            'provider' => 'wppconnect',
            'data' => $result,
        ]);
    }
}

