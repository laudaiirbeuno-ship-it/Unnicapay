<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ClientBase\ClientBaseWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ClientBaseWebhookController extends Controller
{
    public function __invoke(Request $request, ClientBaseWebhookService $webhooks): JsonResponse
    {
        $webhooks->verifyToken($request);

        $payload = $request->json()->all();
        if (! is_array($payload) || $payload === []) {
            $payload = $request->all();
        }

        $result = $webhooks->process($payload);

        return response()->json($result['body'], $result['status']);
    }
}
