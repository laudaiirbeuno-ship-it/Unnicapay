<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\ChargeNotificationLog;
use App\Models\Client;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ChargeRecoveryNotifier
{
    public function __construct(
        private readonly WppconnectClient $wppconnect,
        private readonly SmsMarketSmsSender $smsMarket
    ) {}

    /**
     * Intervalos em dias: [após vencimento p/ 1º envio, após 1º envio p/ 2º, após 2º p/ 3º].
     *
     * @return array{0:int,1:int,2:int}
     */
    public function sequenceGapsDays(string $sequence): array
    {
        return match ($sequence) {
            'agressiva' => [0, 1, 1],
            'amigavel' => [2, 5, 7],
            default => [1, 2, 4],
        };
    }

    /**
     * @return list<non-empty-string>
     */
    public function enabledChannels(User $owner): array
    {
        return $owner->enabledChargeNotificationChannels();
    }

    public function renderMessage(User $owner, Charge $charge, Client $client, int $stageIndex): string
    {
        $templates = [
            0 => (string) ($owner->collection_message_1 ?? ''),
            1 => (string) ($owner->collection_message_2 ?? ''),
            2 => (string) ($owner->collection_message_3 ?? ''),
        ];
        $raw = $templates[$stageIndex] ?? '';
        if (trim($raw) === '') {
            $raw = $this->defaultTemplate($stageIndex);
        }

        return $this->replacePlaceholders($raw, $owner, $charge, $client);
    }

    /**
     * Envia cobrança/recuperação pelos canais habilitados. Não altera a cobrança.
     *
     * @return array<string, bool> canal => sucesso
     */
    public function sendChargeReminder(User $owner, Client $client, Charge $charge, int $stageIndex, string $source = 'manual', ?string $customBody = null): array
    {
        $channels = $this->enabledChannels($owner);
        if ($channels === []) {
            return [];
        }

        $body = $customBody ?? $this->renderMessage($owner, $charge, $client, $stageIndex);
        $results = [];
        $preview = Str::limit($body, 300, '');

        foreach ($channels as $channel) {
            $detail = match ($channel) {
                'whatsapp' => $this->sendWhatsappDetailed($owner, $client, $body),
                'sms' => $this->sendSmsDetailed($owner, $client, $body),
                'email' => $this->sendEmailDetailed($owner, $client, $body, $charge),
                default => ['ok' => false, 'error' => 'Canal desconhecido'],
            };

            ChargeNotificationLog::query()->create([
                'user_id' => $owner->id,
                'charge_id' => $charge->id,
                'client_id' => $client->id,
                'channel' => $channel,
                'stage' => $stageIndex,
                'source' => $source,
                'success' => $detail['ok'],
                'error_message' => $detail['error'],
                'body_preview' => $preview,
            ]);

            $results[$channel] = $detail['ok'];
        }

        return $results;
    }

    /**
     * Verifica se a cobrança inadimplente deve avançar na régua e envia se aplicável.
     */
    public function processChargeIfDue(Charge $charge): bool
    {
        if (! $this->isDelinquent($charge)) {
            return false;
        }

        $owner = $charge->user;
        $client = $charge->client;
        if ($owner === null || $client === null) {
            return false;
        }

        if ($this->enabledChannels($owner) === []) {
            return false;
        }

        $gaps = $this->sequenceGapsDays((string) ($owner->collection_sequence ?? 'moderada'));
        $stage = (int) $charge->collection_reminder_stage;
        $due = $charge->due_date->copy()->startOfDay();
        $today = now()->startOfDay();
        if ($today->lt($due)) {
            return false;
        }

        $overdueDays = (int) $due->diffInDays($today);

        if ($stage <= 0) {
            if ($overdueDays < $gaps[0]) {
                return false;
            }
        } elseif ($stage === 1) {
            $last = $charge->collection_last_reminder_at;
            if ($last === null) {
                return false;
            }
            $wait = $gaps[1] ?? 1;
            if ((int) $last->copy()->startOfDay()->diffInDays($today) < $wait) {
                return false;
            }
        } else {
            $last = $charge->collection_last_reminder_at;
            if ($last === null) {
                return false;
            }
            $wait = $gaps[2] ?? 1;
            if ((int) $last->copy()->startOfDay()->diffInDays($today) < $wait) {
                return false;
            }
        }

        $stageToSend = min(2, max(0, $stage));
        $this->sendChargeReminder($owner, $client, $charge, $stageToSend, 'regua');

        $charge->forceFill([
            'collection_reminder_stage' => min(3, $stage + 1),
            'collection_last_reminder_at' => now(),
        ])->save();

        return true;
    }

    /**
     * Notificação de boas-vindas quando a fatura é criada.
     */
    public function sendChargeCreatedNotice(User $owner, Client $client, Charge $charge): array
    {
        $channels = $this->enabledChannels($owner);
        if ($channels === []) {
            return [];
        }

        $template = 'Olá {cliente}, a {empresa} gerou uma nova fatura para você no valor de R$ {valor}, com vencimento em {vencimento}. '
            .'Pague de forma rápida e segura em {link_fatura}. '
            .'Dados do emitente: {empresa} | CNPJ: {empresa_cnpj} | {empresa_endereco}.';

        $body = $this->replacePlaceholders($template, $owner, $charge, $client);
        return $this->sendChargeReminder($owner, $client, $charge, 0, 'criacao', $body);
    }

    private function isDelinquent(Charge $charge): bool
    {
        if ($charge->status === Charge::STATUS_PAGO) {
            return false;
        }

        return $charge->countsAsDelinquent();
    }

    private function replacePlaceholders(string $template, User $owner, Charge $charge, Client $client): string
    {
        $repl = [
            '{cliente}' => $client->name,
            '{valor}' => number_format((float) $charge->amount, 2, ',', '.'),
            '{vencimento}' => $charge->due_date->format('d/m/Y'),
            '{emissao}' => $charge->issued_at->format('d/m/Y'),
            '{empresa}' => (string) ($owner->company?->name ?? $owner->name),
            '{empresa_cnpj}' => (string) ($owner->company?->cnpj ?? 'Não informado'),
            '{empresa_endereco}' => (string) ($owner->company?->address ?? 'Endereço não informado'),
            '{empresa_cidade_uf}' => trim((string) (($owner->company?->city ?? '') . '/' . ($owner->company?->state ?? ''))),
            '{categoria}' => (string) ($charge->category ?? ''),
            '{forma_pagamento}' => (string) ($charge->payment_method ?? ''),
            '{link_fatura}' => (string) ($charge->public_checkout_url ?: route('checkout.show', ['publicToken' => $charge->public_token])),
        ];

        return str_replace(array_keys($repl), array_values($repl), $template);
    }

    private function defaultTemplate(int $stageIndex): string
    {
        return match ($stageIndex) {
            0 => 'Olá {cliente}, identificamos pendência no valor de R$ {valor} com vencimento em {vencimento}. Por favor regularize.',
            1 => '{cliente}, lembrete: cobrança de R$ {valor} vencida em {vencimento}. Entre em contacto conosco.',
            default => '{cliente}: último aviso sobre R$ {valor} ({vencimento}). Regularize para evitar restricções.',
        };
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    private function sendWhatsappDetailed(User $owner, Client $client, string $body): array
    {
        $session = trim((string) ($owner->whatsapp_session_name ?? ''));
        if ($session === '') {
            $session = 'user_'.$owner->id;
            $owner->whatsapp_session_name = $session;
            $owner->save();
        }
        $phone = $this->normalizeBrazilPhoneDigits($client->phone ?? '');
        if ($phone === '') {
            return ['ok' => false, 'error' => 'Telefone do cliente em falta ou inválido.'];
        }
        try {
            $status = $this->wppconnect->status($session);
            $statusText = strtolower((string) (data_get($status, 'status') ?? data_get($status, 'message') ?? ''));
            if (! str_contains($statusText, 'connected')) {
                // Mantém a sessão viva para permitir o scan QR do próprio usuário.
                $this->wppconnect->startSession($session);
                $owner->integration_whatsapp_online = false;
                $owner->save();

                return ['ok' => false, 'error' => 'WhatsApp desconectado. Escaneie o QR Code da sua sessão para enviar mensagens.'];
            }

            $this->wppconnect->sendText($phone, $body, $session);
            $owner->integration_whatsapp_online = true;
            $owner->whatsapp_connected_at = now();
            $owner->save();

            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            Log::warning('WhatsApp cobrança falhou', ['user_id' => $owner->id, 'e' => $e->getMessage()]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    private function sendSmsDetailed(User $owner, Client $client, string $body): array
    {
        if (trim((string) ($owner->smsmarket_api_key ?? '')) === '') {
            return ['ok' => false, 'error' => 'Chave SMSMarket não configurada.'];
        }
        $phone = $this->normalizeBrazilPhoneDigits($client->phone ?? '');
        if ($phone === '') {
            return ['ok' => false, 'error' => 'Telefone do cliente em falta ou inválido.'];
        }

        $ok = $this->smsMarket->send($owner, $phone, Str::limit($body, 600, ''));

        return $ok
            ? ['ok' => true, 'error' => null]
            : ['ok' => false, 'error' => 'Gateway SMS rejeitou ou não respondeu.'];
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    private function sendEmailDetailed(User $owner, Client $client, string $body, Charge $charge): array
    {
        $to = trim((string) ($client->email ?? ''));
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'E-mail do cliente em falta ou inválido.'];
        }

        if (
            $owner->smtp_host === null || $owner->smtp_port === null
            || trim((string) $owner->smtp_username) === '' || trim((string) $owner->smtp_password) === ''
            || trim((string) $owner->smtp_from_email) === ''
        ) {
            return ['ok' => false, 'error' => 'SMTP incompleto no perfil.'];
        }

        try {
            config([
                'mail.mailers.smtp_user_charge' => [
                    'transport' => 'smtp',
                    'host' => $owner->smtp_host,
                    'port' => (int) $owner->smtp_port,
                    'encryption' => $owner->smtp_encryption,
                    'username' => $owner->smtp_username,
                    'password' => $owner->smtp_password,
                    'timeout' => 20,
                ],
                'mail.from.address' => $owner->smtp_from_email,
                'mail.from.name' => $owner->smtp_from_name ?: $owner->name,
            ]);

            Mail::mailer('smtp_user_charge')->raw($body, function ($m) use ($to, $charge): void {
                $m->to($to)->subject('Cobrança / lembrete — venc. '.$charge->due_date->format('d/m/Y'));
            });

            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            Log::warning('E-mail cobrança falhou', ['user_id' => $owner->id, 'e' => $e->getMessage()]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function normalizeBrazilPhoneDigits(?string $phone): string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);
        if ($d === null || $d === '') {
            return '';
        }
        if (str_starts_with($d, '0')) {
            $d = ltrim($d, '0');
        }
        if (str_starts_with($d, '55')) {
            $len = strlen($d);
            if (! in_array($len, [12, 13], true)) {
                return '';
            }

            return $d;
        }

        $len = strlen($d);
        if (! in_array($len, [10, 11], true)) {
            return '';
        }

        if (! str_starts_with($d, '55')) {
            $d = '55'.$d;
        }

        return $d;
    }
}
