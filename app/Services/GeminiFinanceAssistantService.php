<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;

class GeminiFinanceAssistantService
{
    public function isConfigured(?User $user = null): bool
    {
        $key = $this->resolveApiKey($user);

        return is_string($key) && $key !== '';
    }

    /**
     * @param  list<array{role:string,text:string}>  $history
     * @param  array<string,mixed>  $snapshot
     */
    public function answer(User $user, string $question, array $snapshot, array $history = []): ?string
    {
        if (! $this->isConfigured($user)) {
            return null;
        }

        $model = (string) config('services.gemini.model', 'gemini-1.5-flash');
        $apiKey = (string) $this->resolveApiKey($user);

        $systemText = 'Você é um assistente financeiro da Unnicapay. Responda em português do Brasil, de forma objetiva, com valores em BRL. Use SOMENTE os dados fornecidos em JSON. Se faltar dado, diga claramente que não há no sistema.';

        $historyText = collect($history)
            ->take(-6)
            ->map(function (array $item): string {
                $role = $item['role'] === 'assistant' ? 'Assistente' : 'Usuário';
                $text = trim((string) $item['text']);

                return $role.': '.$text;
            })
            ->implode("\n");

        $prompt = "Dados financeiros do utilizador (JSON):\n"
            .json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            ."\n\nHistórico recente:\n"
            .($historyText !== '' ? $historyText : 'Sem histórico.')
            ."\n\nPergunta atual do utilizador:\n".$question;

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $response = Http::timeout(25)
            ->retry(1, 300)
            ->post($url.'?key='.urlencode($apiKey), [
                'system_instruction' => [
                    'parts' => [
                        ['text' => $systemText],
                    ],
                ],
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'maxOutputTokens' => 600,
                ],
            ]);

        if (! $response->successful()) {
            return null;
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

        return is_string($text) && trim($text) !== '' ? trim($text) : null;
    }

    private function resolveApiKey(?User $user): ?string
    {
        $userKey = is_string($user?->gemini_api_key ?? null) ? trim((string) $user->gemini_api_key) : '';
        if ($userKey !== '') {
            return $userKey;
        }

        $globalKey = (string) config('services.gemini.api_key');

        return $globalKey !== '' ? $globalKey : null;
    }
}

