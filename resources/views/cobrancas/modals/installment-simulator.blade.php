<x-modal-frame open-when="cobrancaModal === 'installment-simulator'" close-with="cobrancaModal = null" max-class="max-w-3xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m-7 4h8m-9 4h10M5 4h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Simulador de parcelamento</h4>
                <p class="text-xs text-slate-500">Simulacao de parcelamento no cartao de credito.</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700" @click="cobrancaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <div class="max-h-[min(80vh,640px)] overflow-y-auto px-6 py-5 space-y-4">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Valor da cobranca</label>
                <input type="text" x-model="installmentSimulator.amount" inputmode="decimal" placeholder="0,00" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Quantidade maxima de parcelas</label>
                <input type="number" min="1" max="12" x-model="installmentSimulator.max_installments" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Maximo de parcelas sem juros</label>
                <input type="number" min="1" max="12" x-model="installmentSimulator.max_installments_without_fee" placeholder="Opcional" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
        </div>

        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-700">
            <input type="checkbox" x-model="installmentSimulator.by_installment_module" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
            <span>Agrupar resultado por tipo de pagamento</span>
        </label>

        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3" x-show="installmentSimulator.by_installment_module" x-cloak>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" value="credit_card" x-model="installmentSimulator.payment_types" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                <span>Cartao de credito</span>
            </label>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" value="credit_card_recurring" x-model="installmentSimulator.payment_types" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                <span>Cartao de credito recorrente</span>
            </label>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" value="credit_card_installments" x-model="installmentSimulator.payment_types" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                <span>Cartao de credito parcelado</span>
            </label>
        </div>

        <p x-show="installmentSimulatorLoading" class="text-xs text-slate-600">Simulando parcelamento...</p>
        <p x-show="installmentSimulatorError" x-text="installmentSimulatorError" class="text-xs text-red-700"></p>

        <div x-show="installmentSimulatorResult" x-cloak class="rounded-lg border border-slate-200 bg-white p-3 text-xs text-slate-700 space-y-2">
            <p class="font-semibold text-slate-900" x-text="installmentSimulatorResult?.message || 'Simulação realizada.'"></p>
            <template x-if="Array.isArray(installmentSimulatorResult?.records) && installmentSimulatorResult.records.length">
                <div class="space-y-1">
                    <template x-for="(record, idx) in installmentSimulatorResult.records" :key="idx">
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded border border-slate-100 px-2 py-1">
                            <span x-text="formatInstallmentPaymentType(record?.payment_type || record?.installment_module || '') || `Opcao ${idx + 1}`"></span>
                            <span class="font-semibold" x-text="formatSimulatorMoney(record?.amount_total ?? record?.amount ?? 0)"></span>
                        </div>
                    </template>
                </div>
            </template>
            <template x-if="!Array.isArray(installmentSimulatorResult?.records) || !installmentSimulatorResult.records.length">
                <pre class="overflow-auto whitespace-pre-wrap rounded bg-slate-50 p-2 text-[11px]" x-text="JSON.stringify(installmentSimulatorResult, null, 2)"></pre>
            </template>
        </div>
    </div>

    <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200/90 px-6 py-4">
        <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="cobrancaModal = null">
            Fechar
        </button>
        <button type="button" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold" @click="runInstallmentSimulator()">
            Simular
        </button>
    </div>
</x-modal-frame>
