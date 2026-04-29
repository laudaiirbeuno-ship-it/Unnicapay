<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class WppconnectClient
{
    /**
     * @throws ConnectionException|RequestException
     */
    public function sendText(string $phone, string $message, ?string $sessionName = null): array
    {
        $baseUrl = rtrim((string) config('services.wppconnect.base_url'), '/');
        $session = $sessionName ?: (string) config('services.wppconnect.session');
        $timeout = (int) config('services.wppconnect.timeout', 20);

        $response = $this->request($baseUrl, $timeout)
            ->post("/api/{$session}/send-message", [
                'phone' => $phone,
                'message' => $message,
                'isGroup' => false,
            ])
            ->throw();

        return $response->json() ?? [];
    }

    /**
     * @throws ConnectionException|RequestException
     */
    public function startSession(string $sessionName): array
    {
        $baseUrl = rtrim((string) config('services.wppconnect.base_url'), '/');
        $timeout = (int) config('services.wppconnect.timeout', 20);

        $response = $this->request($baseUrl, $timeout)
            ->post("/api/{$sessionName}/start-session", [
                'webhook' => null,
                'waitQrCode' => true,
            ])
            ->throw();

        return $response->json() ?? [];
    }

    /**
     * @throws ConnectionException|RequestException
     */
    public function qrcode(string $sessionName): array
    {
        $baseUrl = rtrim((string) config('services.wppconnect.base_url'), '/');
        $timeout = (int) config('services.wppconnect.timeout', 20);

        $response = $this->request($baseUrl, $timeout)
            ->get("/api/{$sessionName}/qrcode-session")
            ->throw();

        return $response->json() ?? [];
    }

    /**
     * @throws ConnectionException|RequestException
     */
    public function status(string $sessionName): array
    {
        $baseUrl = rtrim((string) config('services.wppconnect.base_url'), '/');
        $timeout = (int) config('services.wppconnect.timeout', 20);

        $response = $this->request($baseUrl, $timeout)
            ->get("/api/{$sessionName}/status-session")
            ->throw();

        return $response->json() ?? [];
    }

    private function request(string $baseUrl, int $timeout): \Illuminate\Http\Client\PendingRequest
    {
        $request = Http::baseUrl($baseUrl)
            ->acceptJson()
            ->timeout($timeout);

        $token = (string) config('services.wppconnect.token');
        if ($token !== '') {
            $request = $request->withToken($token);
        }

        $secret = (string) config('services.wppconnect.secret_key');
        if ($secret !== '') {
            $request = $request->withHeaders(['x-api-key' => $secret]);
        }

        return $request;
    }
}

