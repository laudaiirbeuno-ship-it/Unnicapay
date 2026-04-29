<x-modal-frame open-when="assinaturaModal === 'show'" close-with="assinaturaModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Assinatura</h4>
                <p class="text-xs text-slate-500">Detalhes do plano e cobrança</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="assinaturaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="max-h-[min(70vh,560px)] space-y-5 overflow-y-auto px-6 py-5 text-sm">
        <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
            <span class="app-report-strip-icon h-9 w-9 shrink-0">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </span>
            <span class="text-sm font-semibold tracking-tight text-blue-950">Resumo</span>
        </div>
        <dl class="grid grid-cols-2 gap-x-3 gap-y-4">
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Cliente</dt>
                <dd class="mt-0.5 font-medium text-slate-900" x-text="formAssinatura.client_name || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">ID</dt>
                <dd class="mt-0.5 font-medium text-slate-900" x-text="'#' + String(formAssinatura.id || '').padStart(4, '0')"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Plano (catálogo)</dt>
                <dd class="mt-0.5 font-medium text-slate-900" x-text="formAssinatura.plano_nome || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Periodicidade</dt>
                <dd class="mt-0.5 text-slate-800" x-text="({ semanal: 'Semanal', mensal: 'Mensal', anual: 'Anual' }[formAssinatura.plan] || formAssinatura.plan)"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Valor</dt>
                <dd class="mt-0.5 text-slate-800" x-text="'R$ ' + Number(formAssinatura.amount || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 })"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Próxima cobrança</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formAssinatura.next_charge_date ? new Date(formAssinatura.next_charge_date + 'T12:00:00').toLocaleDateString('pt-BR') : '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Frequência (API)</dt>
                <dd class="mt-0.5 font-mono text-xs text-slate-900" x-text="formAssinatura.recurrence_frequency || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Total de ciclos</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formAssinatura.total_cycles != null && formAssinatura.total_cycles !== '' ? formAssinatura.total_cycles : '—'"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Dia de vencimento</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formAssinatura.due_day != null && formAssinatura.due_day !== '' ? formAssinatura.due_day : '—'"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2" x-show="formAssinatura.clientbase_recurrence_uuid">
                <dt class="text-xs font-medium text-slate-500">UUID recorrência (integração)</dt>
                <dd class="mt-0.5 break-all font-mono text-xs text-slate-800" x-text="formAssinatura.clientbase_recurrence_uuid"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2" x-show="formAssinatura.invoice_url">
                <dt class="text-xs font-medium text-slate-500">Link da fatura do mês</dt>
                <dd class="mt-1">
                    <a :href="formAssinatura.invoice_url" target="_blank" class="inline-flex items-center rounded-lg px-2.5 py-1.5 text-xs font-semibold app-brand-muted hover:bg-blue-50 hover:text-blue-700">
                        Abrir fatura
                    </a>
                </dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Status</dt>
                <dd class="mt-0.5 text-slate-800" x-text="({ ativa: 'Ativa', pausada: 'Pausada', cancelada: 'Cancelada' }[formAssinatura.status] || formAssinatura.status)"></dd>
            </div>
        </dl>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200/90 bg-slate-50/90 px-6 py-4">
        <button type="button" class="btn-outline-brand-glow min-h-[2.75rem] px-5 text-sm font-semibold" @click="assinaturaModal = null">Fechar</button>
    </div>
</x-modal-frame>
