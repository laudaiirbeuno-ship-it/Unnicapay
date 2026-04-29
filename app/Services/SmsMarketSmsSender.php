<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsMarketSmsSender
{
    public function send(User $user, string $phoneDigits, string $message): bool
    {
        $key = trim((string) ($user->smsmarket_api_key ?? ''));
        if ($key === '' || $phoneDigits === '') {
            return false;
        }

        $url = trim((string) (config('services.smsmarket.send_url') ?: ''));
        if ($url === '') {
            $url = rtrim((string) config('services.smsmarket.base_url'), '/').'/sms/send';
        }

        $sender = trim((string) ($user->smsmarket_sender ?? ''));

        try {
            $response = Http::timeout((int) config('services.smsmarket.timeout', 20))
                ->withToken($key)
                ->acceptJson()
                ->asJson()
                ->post($url, array_filter([
                    'phone' => $phoneDigits,
                    'to' => $phoneDigits,
                    'number' => $phoneDigits,
                    'message' => $message,
                    'text' => $message,
                    'sender' => $sender !== '' ? $sender : null,
                ], fn ($v) => $v !== null && $v !== ''));

            if ($response->successful()) {
                return true;
            }

            $fallback = Http::timeout((int) config('services.smsmarket.timeout', 20))
                ->acceptJson()
                ->asForm()
                ->post($url, array_filter([
                    'key' => $key,
                    'token' => $key,
                    'celular' => $phoneDigits,
                    'phone' => $phoneDigits,
                    'mensagem' => $message,
                    'message' => $message,
                    'sender' => $sender !== '' ? $sender : null,
                ], fn ($v) => $v !== null && $v !== ''));

            if ($fallback->successful()) {
                return true;
            }

            Log::warning('SMSMarket envio falhou', [
                'user_id' => $user->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('SMSMarket envio exceção', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
