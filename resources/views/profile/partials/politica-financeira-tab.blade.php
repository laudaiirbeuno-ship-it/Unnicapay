{{-- Política Financeira: configuração de juros, multas, negativação e descontos padrão do usuário. --}}

<div x-show="tab === 'politica-financeira'" x-cloak class="space-y-6">
    <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 pb-4 pt-6">
            <h2 class="text-base font-semibold text-neutral-950">Política Financeira</h2>
            <p class="mt-1 text-sm text-slate-600">Configure os parâmetros financeiros padrão que serão aplicados às suas cobranças.</p>
        </div>

        <form method="post" action="{{ route('profile.politica-financeira.update') }}" class="flex flex-col">
            @csrf
            @method('patch')
            <input type="hidden" name="return_tab" value="politica-financeira">
            
            <div class="space-y-6 px-6 py-5">
                {{-- Negativação SERASA --}}
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <svg class="h-5 w-5 text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <h3 class="text-sm font-semibold text-slate-800">Negativação SERASA</h3>
                    </div>
                    
                    <label class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 cursor-pointer hover:bg-slate-50">
                        <input type="hidden" name="enable_negativacao_serasa" value="0">
                        <span class="text-sm font-medium text-slate-800">Negativar conta automática após atraso</span>
                        <input 
                            type="checkbox" 
                            name="enable_negativacao_serasa" 
                            value="1" 
                            @checked(old('enable_negativacao_serasa', $user->enable_negativacao_serasa ?? false))
                            class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]"
                        >
                    </label>
                    
                    <div class="mt-3 rounded-lg bg-slate-50 p-4">
                        <label for="dias-negativacao" class="block text-xs font-semibold text-slate-600 uppercase mb-3">
                            Dias de atraso antes da negativação
                        </label>
                        <div class="flex items-center gap-4">
                            <input 
                                id="dias-negativacao"
                                type="range" 
                                name="dias_negativacao_serasa" 
                                min="1" 
                                max="180" 
                                value="{{ old('dias_negativacao_serasa', $user->dias_negativacao_serasa ?? 30) }}"
                                class="flex-1 h-2 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-[var(--brand,#1d4ed8)]"
                            >
                            <span class="font-semibold text-slate-900 text-center whitespace-nowrap min-w-[3rem]" id="dias-value">
                                {{ old('dias_negativacao_serasa', $user->dias_negativacao_serasa ?? 30) }}
                            </span>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Padrão: 30 dias</p>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-6"></div>

                {{-- Juros de Mora --}}
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <svg class="h-5 w-5 text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <h3 class="text-sm font-semibold text-slate-800">Juros de Mora</h3>
                    </div>
                    <label class="mb-3 flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 cursor-pointer hover:bg-slate-50">
                        <input type="hidden" name="enable_juros_mora" value="0">
                        <span class="text-sm font-medium text-slate-800">Aplicar juros de mora nesta conta</span>
                        <input
                            type="checkbox"
                            name="enable_juros_mora"
                            value="1"
                            @checked(old('enable_juros_mora', $user->enable_juros_mora ?? true))
                            class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]"
                        >
                    </label>
                    
                    <div class="rounded-lg bg-slate-50 p-4">
                        <label for="juros-mora" class="block text-xs font-semibold text-slate-600 uppercase mb-3">
                            Percentual mensal (% a.m.)
                        </label>
                        <div class="relative">
                            <input 
                                id="juros-mora"
                                type="number" 
                                name="juros_mora_percentual" 
                                min="0" 
                                max="100" 
                                step="0.01"
                                value="{{ old('juros_mora_percentual', $user->juros_mora_percentual ?? 0) }}"
                                placeholder="2.00"
                                class="app-input-focus w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none pr-8"
                            >
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 font-medium">%</span>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Exemplo: 2% ao mês sobre o saldo devedor</p>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-6"></div>

                {{-- Multa por Atraso --}}
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <svg class="h-5 w-5 text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4v2m0 0v2M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <h3 class="text-sm font-semibold text-slate-800">Multa por Atraso</h3>
                    </div>
                    <label class="mb-3 flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 cursor-pointer hover:bg-slate-50">
                        <input type="hidden" name="enable_multa_atraso" value="0">
                        <span class="text-sm font-medium text-slate-800">Aplicar multa por atraso nesta conta</span>
                        <input
                            type="checkbox"
                            name="enable_multa_atraso"
                            value="1"
                            @checked(old('enable_multa_atraso', $user->enable_multa_atraso ?? true))
                            class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]"
                        >
                    </label>
                    
                    <div class="rounded-lg bg-slate-50 p-4">
                        <label for="multa-atraso" class="block text-xs font-semibold text-slate-600 uppercase mb-3">
                            Percentual sobre o valor original (%)
                        </label>
                        <div class="relative">
                            <input 
                                id="multa-atraso"
                                type="number" 
                                name="multa_atraso_percentual" 
                                min="0" 
                                max="100" 
                                step="0.01"
                                value="{{ old('multa_atraso_percentual', $user->multa_atraso_percentual ?? 0) }}"
                                placeholder="5.00"
                                class="app-input-focus w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none pr-8"
                            >
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 font-medium">%</span>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Exemplo: 5% cobrado uma vez quando a cobrança atrasa</p>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-6"></div>

                {{-- Desconto por Pagamento em Dia --}}
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <svg class="h-5 w-5 text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <h3 class="text-sm font-semibold text-slate-800">Desconto por Pagamento em Dia</h3>
                    </div>
                    <label class="mb-3 flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 cursor-pointer hover:bg-slate-50">
                        <input type="hidden" name="enable_desconto_pagamento_dia" value="0">
                        <span class="text-sm font-medium text-slate-800">Aplicar desconto por pagamento em dia</span>
                        <input
                            type="checkbox"
                            name="enable_desconto_pagamento_dia"
                            value="1"
                            @checked(old('enable_desconto_pagamento_dia', $user->enable_desconto_pagamento_dia ?? false))
                            class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]"
                        >
                    </label>
                    
                    <div class="rounded-lg bg-slate-50 p-4">
                        <label for="desconto-dia" class="block text-xs font-semibold text-slate-600 uppercase mb-3">
                            Percentual de desconto (%)
                        </label>
                        <div class="relative">
                            <input 
                                id="desconto-dia"
                                type="number" 
                                name="desconto_pagamento_dia_percentual" 
                                min="0" 
                                max="100" 
                                step="0.01"
                                value="{{ old('desconto_pagamento_dia_percentual', $user->desconto_pagamento_dia_percentual ?? 0) }}"
                                placeholder="3.00"
                                class="app-input-focus w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none pr-8"
                            >
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 font-medium">%</span>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Exemplo: 3% de desconto se pagar dentro do prazo</p>
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 px-6 py-4">
                <button 
                    type="submit" 
                    class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Guardar configuração
                </button>
                @if ($errors->has('politica-financeira'))
                    <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-4 py-2">
                        <p class="text-xs font-medium text-red-700">{{ $errors->first('politica-financeira') }}</p>
                    </div>
                @endif
            </div>
        </form>
    </div>

    <div class="rounded-2xl border border-blue-200/70 bg-blue-50/50 px-6 py-4">
        <div class="flex gap-3">
            <svg class="h-5 w-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <p class="text-sm font-medium text-blue-900">Como funcionam estas políticas</p>
                <ul class="mt-2 space-y-1 text-xs text-blue-800">
                    <li>• <strong>Negativação:</strong> Envia automaticamente os dados para SERASA após o período configurado</li>
                    <li>• <strong>Juros:</strong> Percentual mensal cobrado sobre o saldo em atraso</li>
                    <li>• <strong>Multa:</strong> Taxa única cobrada assim que a cobrança atrasa</li>
                    <li>• <strong>Desconto:</strong> Redução aplicada automaticamente se o cliente pagar dentro do prazo</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const slider = document.getElementById('dias-negativacao');
        const sliderValue = document.getElementById('dias-value');
        
        if (slider && sliderValue) {
            slider.addEventListener('input', function() {
                sliderValue.textContent = this.value;
            });
        }
    });
</script>
