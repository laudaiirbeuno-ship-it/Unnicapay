<x-modal-frame open-when="inadimplenciaModal === 'show'" close-with="inadimplenciaModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Inadimplência</h4>
                <p class="text-xs text-slate-500">Detalhes do registro</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="inadimplenciaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="max-h-[min(70vh,560px)] space-y-5 overflow-y-auto px-6 py-5 text-sm">
        <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
            <span class="app-report-strip-icon h-9 w-9 shrink-0">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </span>
            <span class="text-sm font-semibold tracking-tight text-blue-950">Resumo</span>
        </div>
        <dl class="grid grid-cols-2 gap-x-3 gap-y-4">
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Cliente</dt>
                <dd class="mt-0.5 font-medium text-slate-900" x-text="formInadimplencia.client_name || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">ID</dt>
                <dd class="mt-0.5 font-medium text-slate-900" x-text="'#' + String(formInadimplencia.id || '').padStart(4, '0')"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Status</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formInadimplencia.status === 'negativado' ? 'Negativado' : 'Cobrando'"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Valor em atraso</dt>
                <dd class="mt-0.5 text-slate-800" x-text="'R$ ' + Number(formInadimplencia.valor_em_atraso || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 })"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Dias em atraso</dt>
                <dd class="mt-0.5 text-slate-800" x-text="(formInadimplencia.dias_em_atraso || '0') + ' dias'"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Última cobrança enviada</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formInadimplencia.ultima_cobranca_enviada ? new Date(formInadimplencia.ultima_cobranca_enviada + 'T12:00:00').toLocaleDateString('pt-BR') : '—'"></dd>
            </div>
        </dl>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200/90 bg-slate-50/90 px-6 py-4">
        <button type="button" class="btn-outline-brand-glow min-h-[2.75rem] px-5 text-sm font-semibold" @click="inadimplenciaModal = null">Fechar</button>
    </div>
</x-modal-frame>
