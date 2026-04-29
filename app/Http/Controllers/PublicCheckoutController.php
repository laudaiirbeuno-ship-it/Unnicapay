<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use Illuminate\Http\Request;

class PublicCheckoutController extends Controller
{
    /**
     * Exibe a página de checkout com branding customizado do comerciante.
     * sem nenhuma identificação de ClientBase visível.
     */
    public function show(Request $request, string $publicToken)
    {
        $charge = Charge::where('public_token', $publicToken)
            ->with('user', 'client')
            ->firstOrFail();

        // Verificar se a cobrança ainda é válida (não deletada, etc)
        if ($charge->user->deleted_at !== null || $charge->deleted_at !== null) {
            abort(404, 'Cobrança não disponível');
        }

        $user = $charge->user;
        $client = $charge->client;
        $preferredMethod = $this->normalizePreferredPaymentMethod(
            (string) ($request->query('pm', $charge->payment_method ?? ''))
        );
        $availableMethods = $this->getAvailablePaymentMethods($user);
        $hasPreferredMethod = $preferredMethod !== ''
            && collect($availableMethods)->contains(fn (array $m): bool => ($m['id'] ?? '') === $preferredMethod);
        $activePolicies = $this->resolveActivePoliciesForCharge($charge);

        // Dados para renderizar a fatura com branding
        $checkoutData = [
            'charge_id' => $charge->id,
            'title' => $charge->title,
            'description' => $charge->description,
            'amount' => $charge->amount,
            'amount_formatted' => number_format($charge->amount, 2, ',', '.'),
            'due_date' => $charge->due_date?->format('d/m/Y'),
            'issued_at' => $charge->issued_at?->format('d/m/Y'),
            'merchant_name' => $user->company?->name ?? $user->name,
            'merchant_logo' => $user->company?->logo_path
                ? asset('storage/' . $user->company->logo_path)
                : asset('images/' . rawurlencode('Logo UnnicaPay com escudo e checkmark.png')),
            'merchant_accent_color' => $user->invoice_accent_color ?? $user->accent_color ?? '#1D4ED8',
            'client_name' => $client->name,
            'client_email' => $client->email,
            'client_document' => $client->document,
            'payment_methods' => $availableMethods,
            'preferred_payment_method' => $hasPreferredMethod ? $preferredMethod : null,
            'auto_open_payment' => $hasPreferredMethod,
            'clientbase_checkout_url' => $charge->clientbase_checkout_url,
            'status' => $charge->status,
            // Invoice customization settings
            'invoice_footer_message' => $user->invoice_footer_message,
            'show_payer_details' => $user->invoice_show_payer_details ?? true,
            'show_dates' => $user->invoice_show_dates ?? true,
            'show_payment_methods' => $user->invoice_show_payment_methods ?? true,
            'active_policies' => $activePolicies,
        ];

        // Registrar visualização
        $charge->increment('open_count');

        return view('public.checkout', [
            'charge' => $charge,
            'checkoutData' => $checkoutData,
        ]);
    }

    /**
     * Processa o pagamento via API (redireciona para ClientBase para completar transação).
     */
    public function processPayment(Request $request, string $publicToken)
    {
        $charge = Charge::where('public_token', $publicToken)->firstOrFail();

        // Validar dados do pagamento
        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'in:PIX,Boleto,Cartão,TED,BolePix'],
            'payer_name' => ['required', 'string', 'max:255'],
            'payer_email' => ['required', 'email', 'max:255'],
            'payer_document' => ['required', 'string', 'max:20'],
        ]);

        // Se houver clientbase_checkout_url, redirecionar já no método escolhido
        if (filled($charge->clientbase_checkout_url)) {
            $method = $this->normalizePreferredPaymentMethod((string) $validated['payment_method']);
            $target = (string) $charge->clientbase_checkout_url;

            $query = match ($method) {
                'PIX' => [
                    'payment_method' => 'pix',
                    'pm' => 'pix',
                ],
                'Boleto' => [
                    'payment_method' => 'boleto',
                    'pm' => 'boleto',
                ],
                'Cartão' => [
                    'payment_method' => 'card',
                    'pm' => 'card',
                ],
                'TED' => [
                    'payment_method' => 'ted',
                    'pm' => 'ted',
                ],
                'BolePix' => [
                    'payment_method' => 'bolepix',
                    'pm' => 'bolepix',
                ],
                default => [],
            };

            if ($query !== []) {
                $separator = str_contains($target, '?') ? '&' : '?';
                $target .= $separator.http_build_query($query);
            }

            return redirect($target);
        }

        // Caso contrário, retornar erro
        return back()->with('error', 'Opções de pagamento não disponíveis no momento.');
    }

    /**
     * API para obter detalhes da fatura (AJAX).
     */
    public function details(string $publicToken)
    {
        $charge = Charge::where('public_token', $publicToken)
            ->with('user', 'client')
            ->firstOrFail();

        return response()->json([
            'id' => $charge->id,
            'title' => $charge->title,
            'description' => $charge->description,
            'amount' => (float) $charge->amount,
            'amount_formatted' => number_format($charge->amount, 2, ',', '.'),
            'due_date' => $charge->due_date?->format('Y-m-d'),
            'issued_at' => $charge->issued_at?->format('Y-m-d'),
            'status' => $charge->status,
            'open_count' => $charge->open_count,
            'merchant' => [
                'name' => $charge->user->company?->name ?? $charge->user->name,
                'email' => $charge->user->email,
                'logo' => $charge->user->company?->logo_path ? asset('storage/' . $charge->user->company->logo_path) : null,
                'accent_color' => $charge->user->accent_color,
            ],
            'payer' => [
                'name' => $charge->client->name,
                'email' => $charge->client->email,
                'document' => $charge->client->document,
            ],
        ]);
    }

    private function getAvailablePaymentMethods(\App\Models\User $user): array
    {
        $methods = [];

        if ($user->allow_payment_pix) {
            $methods[] = [
                'id' => 'PIX',
                'name' => 'PIX',
                'icon' => 'pix',
                'description' => 'Pagamento instantâneo',
            ];
        }

        if ($user->allow_payment_boleto) {
            $methods[] = [
                'id' => 'Boleto',
                'name' => 'Boleto',
                'icon' => 'boleto',
                'description' => 'Código de barras',
            ];
        }

        if ($user->allow_payment_cartao) {
            $methods[] = [
                'id' => 'Cartão',
                'name' => 'Cartão de Crédito',
                'icon' => 'card',
                'description' => 'Parcelado em até 12x',
            ];
        }

        if ($user->allow_payment_ted) {
            $methods[] = [
                'id' => 'TED',
                'name' => 'Transferência',
                'icon' => 'transfer',
                'description' => 'Transferência bancária',
            ];
        }
        if ($user->allow_payment_bolepix) {
            $methods[] = [
                'id' => 'BolePix',
                'name' => 'BolePix',
                'icon' => 'bolepix',
                'description' => 'Boleto com QR Code PIX em destaque',
            ];
        }

        return $methods;
    }

    private function normalizePreferredPaymentMethod(string $method): string
    {
        $normalized = mb_strtolower(trim($method));

        return match ($normalized) {
            'pix' => 'PIX',
            'boleto' => 'Boleto',
            'cartão', 'cartao', 'cartão de crédito', 'cartao de credito' => 'Cartão',
            'ted', 'transferência', 'transferencia' => 'TED',
            'bolepix' => 'BolePix',
            'cliente escolhe', 'cliente_escolhe' => '',
            default => '',
        };
    }

    /**
     * @return list<array{id:string,title:string,description:string}>
     */
    private function resolveActivePoliciesForCharge(Charge $charge): array
    {
        $policies = [];

        if ((bool) ($charge->serasa_negativation_enabled ?? false) && (int) ($charge->serasa_negativation_after_days ?? 0) > 0) {
            $days = (int) $charge->serasa_negativation_after_days;
            $policies[] = [
                'id' => 'serasa',
                'title' => 'Negativação automática',
                'description' => "Em caso de atraso, esta fatura poderá ser negativada após {$days} dia(s).",
            ];
        }

        if ((float) ($charge->interest_percent_month ?? 0) > 0) {
            $interest = number_format((float) $charge->interest_percent_month, 2, ',', '.');
            $policies[] = [
                'id' => 'juros',
                'title' => 'Juros de mora',
                'description' => "Atrasos geram juros de {$interest}% ao mês sobre o saldo devedor.",
            ];
        }

        if ((float) ($charge->fine_percent ?? 0) > 0) {
            $fine = number_format((float) $charge->fine_percent, 2, ',', '.');
            $policies[] = [
                'id' => 'multa',
                'title' => 'Multa por atraso',
                'description' => "Após vencimento, é aplicada multa única de {$fine}% sobre o valor da fatura.",
            ];
        }

        if ((float) ($charge->on_time_discount_percent ?? 0) > 0) {
            $discount = number_format((float) $charge->on_time_discount_percent, 2, ',', '.');
            $policies[] = [
                'id' => 'desconto',
                'title' => 'Desconto por pagamento em dia',
                'description' => "Pagamentos até o vencimento recebem desconto de {$discount}%.",
            ];
        }

        return $policies;
    }
}
