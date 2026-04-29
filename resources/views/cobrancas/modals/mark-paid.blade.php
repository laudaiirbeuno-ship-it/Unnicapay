<x-modal-frame open-when="cobrancaModal === 'mark-paid'" close-with="cobrancaModal = null" max-class="max-w-lg">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 ring-1 ring-emerald-200/80">
                <svg class="h-6 w-6 text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Marcar como paga</h4>
                <p class="text-xs text-slate-500">Confirme para liquidar a cobrança no painel e na integração.</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="cobrancaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="space-y-3 px-6 py-5 text-sm text-slate-600">
        <p>
            Deseja marcar a cobrança <strong class="text-slate-900" x-text="'#' + String(formCobranca.id || '').padStart(4, '0')"></strong> como
            <strong class="text-slate-900">paga</strong>?
        </p>
        <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">Informe os dados para baixa manual da fatura na integração.</p>
    </div>
    <form method="POST" class="flex flex-wrap justify-end gap-3 border-t border-slate-200/90 bg-slate-50/90 px-6 py-4" x-bind:action="'{{ url('/cobrancas') }}/' + (formCobranca.id || '') + '/marcar-paga'">
        @csrf
        <div class="grid w-full grid-cols-1 gap-3 pb-1 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Valor pago</label>
                <input name="amount_paid" type="number" step="0.01" min="0.01" required :value="formCobranca.amount || ''" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Data do pagamento</label>
                <input name="date_paid" type="date" required :value="formCobranca.paid_at || formCobranca.due_date || ''" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Meio de pagamento</label>
                <select name="direct_type" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                    <option value="boleto">Boleto</option>
                    <option value="pix" selected>Pix</option>
                    <option value="cartão_de_crédito">Cartão de crédito</option>
                    <option value="dinheiro">Dinheiro</option>
                    <option value="transferência">Transferência</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="mb-1 block text-xs font-medium text-slate-600">Comentário</label>
                <input name="comment" type="text" placeholder="Observação opcional..." class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
        </div>
        <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="cobrancaModal = null">Cancelar</button>
        <button type="submit" class="inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl border-0 bg-emerald-700 px-5 text-sm font-semibold text-white shadow-lg shadow-emerald-700/25 hover:bg-emerald-800">
            Confirmar pagamento
        </button>
    </form>
</x-modal-frame>
