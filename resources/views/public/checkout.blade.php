@php
    $accentColor = $checkoutData['merchant_accent_color'] ?? '#1D4ED8';
    $merchantLogo = $checkoutData['merchant_logo'];
    $merchantName = $checkoutData['merchant_name'];
    $dueDateFormatted = $checkoutData['due_date'];
    $preferredMethod = $checkoutData['preferred_payment_method'] ?? null;
    $autoOpenPayment = (bool) ($checkoutData['auto_open_payment'] ?? false);
    $lockPaymentMethod = $preferredMethod !== null;
@endphp

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fatura - {{ $merchantName }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --accent-color: {{ $accentColor }};
        }
        .btn-accent { background-color: var(--accent-color); }
        .btn-accent:hover { opacity: 0.9; }
        .border-accent { border-color: var(--accent-color); }
        .text-accent { color: var(--accent-color); }
    </style>
</head>
<body class="bg-slate-50" style="background-image: radial-gradient(circle at 10% -20%, color-mix(in srgb, var(--accent-color) 16%, transparent), transparent 38%), radial-gradient(circle at 100% 0%, color-mix(in srgb, var(--accent-color) 10%, transparent), transparent 32%);">
    <div class="min-h-screen px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-3xl">
            <div class="mb-4 flex items-center justify-between">
                <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-700" style="border-color: color-mix(in srgb, var(--accent-color) 26%, #cbd5e1); background-color: color-mix(in srgb, var(--accent-color) 8%, #ffffff);">
                    Fatura Premium
                </span>
                <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-800">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Ambiente Seguro
                </span>
            </div>
            {{-- Header com logo do comerciante --}}
            <div class="rounded-t-3xl border border-b-0 border-slate-200/70 bg-white/95 px-6 py-6 shadow-[0_12px_34px_rgba(15,23,42,0.12)] backdrop-blur sm:px-8">
                <div class="flex items-center justify-between gap-4">
                    @if ($merchantLogo)
                        <img src="{{ $merchantLogo }}" alt="{{ $merchantName }}" class="h-12 object-contain">
                    @else
                        <h1 class="text-2xl font-bold text-accent">{{ $merchantName }}</h1>
                    @endif
                    <div class="hidden text-right sm:block">
                        <p class="text-[11px] uppercase tracking-wider text-slate-500">Emitente</p>
                        <p class="text-sm font-semibold text-slate-900">{{ $merchantName }}</p>
                    </div>
                </div>
            </div>

            {{-- Conteúdo da fatura --}}
            <div class="space-y-8 rounded-b-3xl border border-slate-200/70 bg-white/95 p-6 shadow-[0_12px_34px_rgba(15,23,42,0.12)] backdrop-blur sm:p-8">
                {{-- Informações da fatura --}}
                <div>
                    <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-600">Detalhes da Fatura</h2>
                    <div class="grid gap-3 md:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                            <p class="text-[11px] uppercase tracking-wider text-slate-500">Título</p>
                            <p class="mt-1 text-sm font-semibold text-slate-900">{{ $checkoutData['title'] }}</p>
                        </div>
                        @if ($checkoutData['description'])
                            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Descrição</p>
                                <p class="mt-1 text-sm font-medium text-slate-900">{{ $checkoutData['description'] }}</p>
                            </div>
                        @endif
                        @if ($checkoutData['show_dates'])
                            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Emissão</p>
                                <p class="mt-1 text-sm font-medium text-slate-900">{{ $checkoutData['issued_at'] }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Vencimento</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $dueDateFormatted }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Valor devido --}}
                <div class="rounded-2xl border-2 border-accent p-6" style="background: color-mix(in srgb, var(--accent-color) 8%, #ffffff);">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600">Valor devido</p>
                    <div class="flex items-end justify-between gap-3">
                        <p class="text-4xl font-bold text-accent sm:text-5xl">R$ {{ $checkoutData['amount_formatted'] }}</p>
                        <span class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Pagamento imediato</span>
                    </div>
                </div>

                {{-- Dados do pagador --}}
                @if ($checkoutData['show_payer_details'])
                    <div>
                        <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-600">Pagador</h2>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Nome</p>
                                <p class="mt-1 font-medium text-slate-900">{{ $checkoutData['client_name'] }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">E-mail</p>
                                <p class="mt-1 font-medium text-slate-900">{{ $checkoutData['client_email'] }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">CPF/CNPJ</p>
                                <p class="mt-1 font-medium text-slate-900">{{ $checkoutData['client_document'] }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                @if (!empty($checkoutData['active_policies']))
                    <div>
                        <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-600">Políticas desta fatura</h2>
                        <div class="space-y-3">
                            @foreach ($checkoutData['active_policies'] as $policy)
                                @php
                                    $isInterest = ($policy['id'] ?? '') === 'juros';
                                    $isFine = ($policy['id'] ?? '') === 'multa';
                                    $isDiscount = ($policy['id'] ?? '') === 'desconto';
                                    $isSerasa = ($policy['id'] ?? '') === 'serasa';
                                    $cardClass = $isDiscount
                                        ? 'border-emerald-200 bg-emerald-50'
                                        : ($isSerasa ? 'border-rose-200 bg-rose-50' : 'border-amber-200 bg-amber-50');
                                    $titleClass = $isDiscount
                                        ? 'text-emerald-900'
                                        : ($isSerasa ? 'text-rose-900' : 'text-amber-900');
                                    $descClass = $isDiscount
                                        ? 'text-emerald-800'
                                        : ($isSerasa ? 'text-rose-800' : 'text-amber-800');
                                @endphp
                                <div class="rounded-xl border px-4 py-3 {{ $cardClass }}">
                                    <div class="flex items-start gap-3">
                                        <span class="mt-0.5">
                                            @if ($isInterest)
                                                <svg class="h-5 w-5 {{ $titleClass }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 10v-1m0 1a9 9 0 100-18 9 9 0 000 18z"/></svg>
                                            @elseif ($isFine)
                                                <svg class="h-5 w-5 {{ $titleClass }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            @elseif ($isDiscount)
                                                <svg class="h-5 w-5 {{ $titleClass }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            @else
                                                <svg class="h-5 w-5 {{ $titleClass }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                            @endif
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold {{ $titleClass }}">{{ $policy['title'] }}</p>
                                            <p class="mt-1 text-sm {{ $descClass }}">{{ $policy['description'] }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Métodos de pagamento --}}
                @if ($checkoutData['show_payment_methods'] && count($checkoutData['payment_methods']) > 0)
                    <div>
                        <h2 class="text-sm font-semibold text-gray-600 uppercase tracking-wide mb-4">Formas de Pagamento</h2>
                        @if ($lockPaymentMethod)
                            <div class="rounded-lg border-2 border-accent bg-blue-50 p-4">
                                <p class="font-medium text-gray-900">{{ $preferredMethod }}</p>
                                <p class="text-sm text-gray-600">Método de pagamento definido para esta cobrança.</p>
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach ($checkoutData['payment_methods'] as $method)
                                    @php $isPreferred = $preferredMethod !== null && $preferredMethod === $method['id']; @endphp
                                    <button 
                                        type="button" 
                                        class="w-full p-4 border-2 rounded-lg hover:border-accent hover:bg-blue-50 transition text-left payment-method {{ $isPreferred ? 'border-accent bg-blue-50' : 'border-gray-200' }}"
                                        data-method="{{ $method['id'] }}"
                                    >
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <p class="font-medium text-gray-900">{{ $method['name'] }}</p>
                                                <p class="text-sm text-gray-600">{{ $method['description'] }}</p>
                                            </div>
                                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                            </svg>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Botão de pagamento --}}
                    <form method="POST" action="{{ route('checkout.pay', ['publicToken' => $charge->public_token]) }}" id="paymentForm" class="space-y-4">
                        @csrf
                        <input type="hidden" name="payment_method" id="paymentMethod" value="{{ $preferredMethod ?? '' }}">
                        <input type="hidden" name="payer_name" value="{{ $checkoutData['client_name'] }}">
                        <input type="hidden" name="payer_email" value="{{ $checkoutData['client_email'] }}">
                        <input type="hidden" name="payer_document" value="{{ $checkoutData['client_document'] }}">
                        
                        @if ($lockPaymentMethod)
                            <div id="autoOpenHint" class="w-full rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-center text-sm font-medium text-blue-900">
                                Abrindo {{ $preferredMethod }} automaticamente...
                            </div>
                            <noscript>
                                <button 
                                    type="submit" 
                                    id="payButton"
                                    class="mt-3 w-full btn-accent text-white font-semibold py-3 rounded-lg hover:shadow-lg transition"
                                >
                                    Continuar para {{ $preferredMethod }}
                                </button>
                            </noscript>
                        @else
                            <button 
                                type="submit" 
                                id="payButton"
                                disabled
                                class="w-full btn-accent text-white font-semibold py-3 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed hover:shadow-lg transition"
                            >
                                Proceder ao Pagamento
                            </button>
                        @endif
                    </form>
                @elseif (filled($checkoutData['clientbase_checkout_url']))
                    {{-- Se não houver métodos habilitados, oferecer link de checkout direto --}}
                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                        <p class="text-sm text-amber-800 mb-4">Opções de pagamento não configuradas. Clique abaixo para processar.</p>
                        <a 
                            href="{{ $checkoutData['clientbase_checkout_url'] }}" 
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block w-full btn-accent text-white font-semibold py-3 rounded-lg text-center hover:shadow-lg transition"
                        >
                            Ir para Pagamento
                        </a>
                    </div>
                @endif

                {{-- Rodapé seguro --}}
                <div class="mx-[-1.5rem] border-t border-slate-200 pt-6 px-6 sm:mx-[-2rem] sm:px-8">
                    <div class="flex items-center justify-center gap-2 text-gray-600">
                        <svg class="h-5 w-5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414L10 3.586l4.707 4.707a1 1 0 01-1.414 1.414L11 6.414V15a1 1 0 11-2 0V6.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                        </svg>
                        <span class="text-sm font-medium">Transação segura, criptografada e validada em tempo real</span>
                    </div>
                </div>

                {{-- Mensagem de rodapé personalizada --}}
                @if (filled($checkoutData['invoice_footer_message']))
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mt-6">
                        <p class="text-sm text-gray-700 whitespace-pre-wrap">{{ $checkoutData['invoice_footer_message'] }}</p>
                    </div>
                @endif
            </div>

            {{-- Rodapé --}}
            <div class="mt-6 text-center text-sm text-slate-600">
                <p class="font-medium text-slate-800">Atendimento comercial e suporte da fatura</p>
                <p>Fale com <strong>{{ $merchantName }}</strong> pelos canais oficiais informados no contrato.</p>
            </div>
        </div>
    </div>

    <script>
        const paymentButtons = document.querySelectorAll('.payment-method');
        const payButton = document.getElementById('payButton');
        const paymentMethodInput = document.getElementById('paymentMethod');
        const paymentForm = document.getElementById('paymentForm');
        const autoOpenEnabled = @json($autoOpenPayment);

        paymentButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                paymentButtons.forEach(b => {
                    b.classList.remove('border-accent', 'bg-blue-50');
                    b.classList.add('border-gray-200');
                });
                
                this.classList.remove('border-gray-200');
                this.classList.add('border-accent', 'bg-blue-50');
                
                paymentMethodInput.value = this.dataset.method;
                if (payButton) {
                    payButton.disabled = false;
                    payButton.textContent = `Proceder com ${this.dataset.method}`;
                }
            });
        });

        paymentForm.addEventListener('submit', function(e) {
            if (!paymentMethodInput.value) {
                e.preventDefault();
                alert('Selecione uma forma de pagamento');
            }
        });

        if (autoOpenEnabled && paymentForm && paymentMethodInput && paymentMethodInput.value) {
            setTimeout(() => {
                paymentForm.submit();
            }, 250);
        }
    </script>
</body>
</html>
