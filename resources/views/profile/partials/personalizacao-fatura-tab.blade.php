{{-- Personalização de Fatura: cores, logo e mensagens customizadas --}}
@php
    $defaultInvoiceAccent = '#1D4ED8';
    $defaultInvoiceFooter = 'UnnicaPay - plataforma oficial de cobrancas digitais da sua empresa. Em caso de duvidas sobre esta fatura, contacte o suporte comercial pelo canal oficial.';
    $invoiceAccent = old('invoice_accent_color', $user->invoice_accent_color ?? $user->accent_color ?? $defaultInvoiceAccent);
    $invoiceFooter = old('invoice_footer_message', $user->invoice_footer_message ?? $defaultInvoiceFooter);
    $invoiceLogo = $user->company?->logo_path
        ? asset('storage/' . $user->company->logo_path)
        : asset('images/' . rawurlencode('Logo UnnicaPay com escudo e checkmark.png'));
@endphp

<div x-show="tab === 'personalizacao-fatura'" x-cloak class="space-y-6">
    <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 pb-4 pt-6">
            <h2 class="text-base font-semibold text-neutral-950">Personalização de Fatura</h2>
            <p class="mt-1 text-sm text-slate-600">Customize a aparência das faturas com suas cores, logo e mensagens.</p>
        </div>

        <form method="post" action="{{ route('profile.personalizacao-fatura.update') }}" enctype="multipart/form-data" class="flex flex-col">
            @csrf
            @method('patch')
            <input type="hidden" name="return_tab" value="personalizacao-fatura">
            
            <div class="space-y-6 px-6 py-5">
                {{-- Logo da Fatura --}}
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <svg class="h-5 w-5 text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <h3 class="text-sm font-semibold text-slate-800">Logo da Fatura</h3>
                    </div>
                    
                    <div class="rounded-lg bg-slate-50 p-4 space-y-4">
                        <div class="flex items-center gap-4">
                            <img src="{{ $invoiceLogo }}" alt="Logo da fatura" class="h-12 object-contain rounded">
                            <div class="flex-1">
                                <p class="text-sm font-medium text-slate-800">
                                    {{ $user->company?->logo_path ? 'Logo atual da empresa' : 'Logo padrão UnnicaPay' }}
                                </p>
                                <p class="text-xs text-slate-600 mt-1">
                                    {{ $user->company?->logo_path ? 'A mesma logo da empresa é exibida nas faturas' : 'Sem logo da empresa, a fatura usa a logo oficial da UnnicaPay' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-6"></div>

                {{-- Cores Personalizadas --}}
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <svg class="h-5 w-5 text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                        </svg>
                        <h3 class="text-sm font-semibold text-slate-800">Cor Principal (Accent)</h3>
                    </div>
                    
                    <div class="rounded-lg bg-slate-50 p-4 space-y-3">
                        <label for="invoice_accent_color" class="block text-xs font-semibold text-slate-600 uppercase mb-2">
                            Cor de Destaques
                        </label>
                        <div class="flex items-center gap-3">
                            <input 
                                id="invoice_accent_color"
                                type="color" 
                                name="invoice_accent_color" 
                                value="{{ $invoiceAccent }}"
                                class="w-16 h-10 rounded-lg border border-slate-200 cursor-pointer"
                            >
                            <div class="flex-1">
                                <p class="text-sm font-medium text-slate-800">Será usada em botões, bordas e títulos</p>
                                <p class="text-xs text-slate-600 mt-1">Padrão: cor de personalização geral</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-6"></div>

                {{-- Mensagem Personalizada --}}
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <svg class="h-5 w-5 text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                        </svg>
                        <h3 class="text-sm font-semibold text-slate-800">Mensagem no Rodapé</h3>
                    </div>
                    
                    <div class="rounded-lg bg-slate-50 p-4">
                        <label for="invoice_footer_message" class="block text-xs font-semibold text-slate-600 uppercase mb-2">
                            Mensagem Personalizada
                        </label>
                        <textarea 
                            id="invoice_footer_message"
                            name="invoice_footer_message" 
                            rows="3"
                            maxlength="500"
                            placeholder="Ex: Dúvidas? Acesse nosso suporte em..."
                            class="app-input-focus w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none"
                        >{{ $invoiceFooter }}</textarea>
                        <p class="text-xs text-slate-500 mt-2">Aparecerá no rodapé da fatura. Máximo 500 caracteres.</p>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-6"></div>

                {{-- Exibir Detalhes do Pagador --}}
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <svg class="h-5 w-5 text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <h3 class="text-sm font-semibold text-slate-800">Conteúdo da Fatura</h3>
                    </div>
                    
                    <div class="space-y-3 rounded-lg bg-slate-50 p-4">
                        <label class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3 cursor-pointer hover:bg-white">
                            <span class="text-sm font-medium text-slate-800">Exibir dados do pagador (nome, e-mail, CPF/CNPJ)</span>
                            <input 
                                type="checkbox" 
                                name="invoice_show_payer_details" 
                                value="1" 
                                @checked(old('invoice_show_payer_details', $user->invoice_show_payer_details ?? true))
                                class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]"
                            >
                        </label>
                        <label class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3 cursor-pointer hover:bg-white">
                            <span class="text-sm font-medium text-slate-800">Exibir informações de vencimento e emissão</span>
                            <input 
                                type="checkbox" 
                                name="invoice_show_dates" 
                                value="1" 
                                @checked(old('invoice_show_dates', $user->invoice_show_dates ?? true))
                                class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]"
                            >
                        </label>
                        <label class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3 cursor-pointer hover:bg-white">
                            <span class="text-sm font-medium text-slate-800">Exibir opções de pagamento</span>
                            <input 
                                type="checkbox" 
                                name="invoice_show_payment_methods" 
                                value="1" 
                                @checked(old('invoice_show_payment_methods', $user->invoice_show_payment_methods ?? true))
                                class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]"
                            >
                        </label>
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 px-6 py-4">
                <button 
                    type="submit" 
                    class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Guardar personalização
                </button>
                @if ($errors->has('personalizacao-fatura'))
                    <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-4 py-2">
                        <p class="text-xs font-medium text-red-700">{{ $errors->first('personalizacao-fatura') }}</p>
                    </div>
                @endif
            </div>
        </form>
    </div>

    {{-- Preview da Fatura --}}
    <div class="rounded-2xl border border-blue-200/70 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-100 px-6 pb-4 pt-6">
            <h2 class="text-base font-semibold text-neutral-950">Pré-visualização</h2>
            <p class="mt-1 text-sm text-slate-600">Como a fatura será exibida para seus clientes</p>
        </div>

        <div class="p-6">
            <div class="max-w-2xl mx-auto bg-gray-50 rounded-lg p-6" style="--brand: {{ $invoiceAccent }}">
                {{-- Preview Header --}}
                <div class="bg-white rounded-t-lg shadow-sm border-b-2" style="border-color: var(--brand);">
                    <div class="px-6 py-4">
                        <img src="{{ $invoiceLogo }}" alt="Logo da fatura" class="h-10 object-contain">
                    </div>
                </div>

                {{-- Preview Content --}}
                <div class="bg-white shadow-lg rounded-b-lg p-6 space-y-4">
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Título:</span>
                            <span class="font-medium text-slate-900">Fatura de Exemplo</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Emissão:</span>
                            <span class="font-medium text-slate-900">{{ now()->format('d/m/Y') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Vencimento:</span>
                            <span class="font-medium text-slate-900">{{ now()->addDays(7)->format('d/m/Y') }}</span>
                        </div>
                    </div>

                    <div class="border-2 rounded-lg p-4" style="background-color: rgba(29, 78, 216, 0.05); border-color: var(--brand);">
                        <p class="text-xs font-semibold text-slate-600 uppercase mb-2">Valor devido</p>
                        <p class="text-3xl font-bold" style="color: var(--brand);">R$ 1.234,56</p>
                    </div>

                    <button class="w-full py-3 rounded-lg font-semibold text-white" style="background-color: var(--brand);">
                        Prosseguir ao Pagamento
                    </button>

                    @if (filled($invoiceFooter))
                        <div class="border-t pt-4 text-center text-xs text-slate-600">
                            <p>{{ $invoiceFooter }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Informações de Ajuda --}}
    <div class="rounded-2xl border border-blue-200/70 bg-blue-50/50 px-6 py-4">
        <div class="flex gap-3">
            <svg class="h-5 w-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <p class="text-sm font-medium text-blue-900">Dicas de Personalização</p>
                <ul class="mt-2 space-y-1 text-xs text-blue-800">
                    <li>• A <strong>cor principal</strong> é usada em botões, bordas e destaques da fatura</li>
                    <li>• A <strong>logo</strong> vem de Dados da empresa. Configure lá para alterar</li>
                    <li>• A <strong>mensagem</strong> no rodapé é perfeita para instruções ou contato de suporte</li>
                    <li>• Altere as <strong>opções de conteúdo</strong> para controlar quais dados aparecem</li>
                </ul>
            </div>
        </div>
    </div>
</div>
