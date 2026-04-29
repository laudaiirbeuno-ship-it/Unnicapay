<x-modal-frame open-when="cobrancaModal === 'reverse'" close-with="cobrancaModal = null" max-class="max-w-lg">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-50 ring-1 ring-amber-200/80">
                <svg class="h-6 w-6 text-amber-800" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Estornar pagamento</h4>
                <p class="text-xs text-slate-500">POST /v1/transactions/{uuid}/reverse</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="cobrancaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="space-y-3 px-6 py-5 text-sm text-slate-600">
        <p>
            Confirma o estorno do pagamento <strong class="text-slate-900" x-text="'#' + String(formCobranca.id || '').padStart(4, '0')"></strong> na API de pagamentos?
            A cobrança passará a <strong class="text-slate-900">Pendente</strong> e, se existir crédito na carteira por liquidação desta cobrança, o valor será debitado.
        </p>
        <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600" x-show="formCobranca.clientbase_payment_uuid">
            <span class="font-medium text-slate-700">UUID do pagamento:</span>
            <span class="mt-1 block break-all font-mono text-slate-800" x-text="formCobranca.clientbase_payment_uuid"></span>
        </p>
        <div class="rounded-lg border border-slate-200 bg-slate-50/90 px-3 py-2.5 text-xs text-slate-600">
            <p class="font-medium text-slate-700">Regras da cobrança</p>
            <p class="mt-1" x-show="formCobranca.fine_percent || formCobranca.interest_percent_month">Multa/juros: <span x-text="[formCobranca.fine_percent, formCobranca.interest_percent_month].filter(Boolean).map(v => Number(v).toLocaleString('pt-BR', { maximumFractionDigits: 2 }) + '%').join(' · ') || '—'"></span></p>
            <p x-show="formCobranca.on_time_discount_percent">Desconto em dia: <span x-text="Number(formCobranca.on_time_discount_percent).toLocaleString('pt-BR', { maximumFractionDigits: 2 }) + '%'"></span></p>
            <p x-show="formCobranca.serasa_negativation_enabled === true || formCobranca.serasa_negativation_enabled === 1 || formCobranca.serasa_negativation_enabled === '1'">Serasa após <span x-text="formCobranca.serasa_negativation_after_days || '15'"></span> dia(s) de atraso</p>
        </div>
    </div>
    <form method="POST" class="flex flex-wrap justify-end gap-3 border-t border-slate-200/90 bg-slate-50/90 px-6 py-4" x-bind:action="'{{ url('/cobrancas') }}/' + (formCobranca.id || '') + '/estornar-clientbase'">
        @csrf
        <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="cobrancaModal = null">Cancelar</button>
        <button type="submit" class="inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl border-0 bg-amber-700 px-5 text-sm font-semibold text-white shadow-lg shadow-amber-700/25 hover:bg-amber-800">Confirmar estorno</button>
    </form>
</x-modal-frame>
