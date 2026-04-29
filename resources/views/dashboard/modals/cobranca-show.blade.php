<x-modal-frame open-when="modal === 'show'" close-with="modal = null" max-class="max-w-2xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 bg-gradient-to-b from-white to-slate-50/40 px-6 py-5">
        <div class="flex min-w-0 flex-1 items-start gap-4">
            <span class="app-modal-icon-tile h-12 w-12 shrink-0" aria-hidden="true">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            </span>
            <div class="min-w-0 pt-0.5">
                <h4 class="text-lg font-semibold tracking-tight text-blue-950">Detalhes da cobrança</h4>
                <p class="mt-1 text-xs font-medium text-slate-500">Visualização somente leitura</p>
            </div>
        </div>
        <button
            type="button"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus-outline-brand"
            @click="modal = null"
            aria-label="Fechar"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="max-h-[min(80vh,600px)] overflow-y-auto px-6 py-5 text-sm leading-relaxed text-slate-600">
        <div class="grid grid-cols-2 gap-6">
            <div class="col-span-2">
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Cliente</p>
                <p class="mt-1 font-bold text-slate-900 text-base" x-text="actionConta?.client_name || '—'"></p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Valor</p>
                <p class="mt-1 font-bold text-blue-600 text-lg" x-text="'R$ ' + Number(actionConta?.amount || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 })"></p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Status</p>
                <div class="mt-1">
                    <template x-if="actionConta?.status === 'Pago'">
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800">Pago</span>
                    </template>
                    <template x-if="actionConta?.status === 'Pendente'">
                        <span class="app-brand-badge">Pendente</span>
                    </template>
                    <template x-if="actionConta?.status === 'Vencido'">
                        <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800">Vencido</span>
                    </template>
                </div>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Vencimento</p>
                <p class="mt-1 font-medium text-slate-700" x-text="actionConta?.due_date ? new Date(actionConta.due_date + 'T12:00:00').toLocaleDateString('pt-BR') : '—'"></p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Pagamento</p>
                <p class="mt-1 font-medium text-slate-700" x-text="actionConta?.payment_method || '—'"></p>
            </div>
            <div class="col-span-2">
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Categoria</p>
                <p class="mt-1 font-medium text-slate-700" x-text="actionConta?.category || 'Geral'"></p>
            </div>
        </div>
    </div>
    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200/90 bg-slate-50/90 px-6 py-4">
        <button
            type="button"
            class="btn-outline-brand-glow min-h-[2.75rem] gap-2 px-5 text-sm font-semibold shadow-sm"
            @click="modal = null"
        >
            Fechar
        </button>
    </div>
</x-modal-frame>
