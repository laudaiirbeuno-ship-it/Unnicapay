<x-modal-frame open-when="relatorioModal === 'show'" close-with="relatorioModal = null" max-class="max-w-3xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Relatório gerado</h4>
                <p class="text-xs text-slate-500">Valores calculados no momento da emissão</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="relatorioModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="max-h-[min(78vh,640px)] space-y-4 overflow-y-auto px-6 py-5 text-sm">
        <dl class="grid grid-cols-2 gap-x-3 gap-y-3">
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">ID</dt>
                <dd class="mt-0.5 font-medium text-slate-900" x-text="'#' + String(formRelatorio.id || '').padStart(4, '0')"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Emitido em</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formRelatorio.emitido_em || '—'"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Tipo</dt>
                <dd class="mt-0.5 font-medium text-slate-900" x-text="formRelatorio.tipo_relatorio || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Escopo</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formRelatorio.label_escopo || '—'"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Alvo / clientes</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formRelatorio.rotulo_escopo || '—'"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-medium text-slate-500">Período</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formRelatorio.periodo_label || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Qtd. cobranças (emitidas no período)</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formRelatorio.total_cobrancas ?? '0'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Cobranças pagas (no período)</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formRelatorio.cobrancas_pagas_quantidade ?? '0'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Cobranças em aberto (até fim)</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formRelatorio.cobrancas_aberto_quantidade ?? '0'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Receita liquidada (período)</dt>
                <dd class="mt-0.5 font-medium text-slate-900" x-text="'R$ ' + Number(formRelatorio.receita_total || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 })"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Valor em aberto</dt>
                <dd class="mt-0.5 text-slate-800" x-text="'R$ ' + Number(formRelatorio.valor_em_aberto || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 })"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Ticket médio (pagas)</dt>
                <dd class="mt-0.5 text-slate-800" x-text="'R$ ' + Number(formRelatorio.ticket_medio_periodo || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 })"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Clientes no escopo</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formRelatorio.total_clientes || '0'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">% adimplência (snapshot)</dt>
                <dd class="mt-0.5 text-slate-800" x-text="Number(formRelatorio.percentual_adimplencia || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) + '%'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Taxa inadimplência</dt>
                <dd class="mt-0.5 text-slate-800" x-text="Number(formRelatorio.taxa_inadimplencia || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) + '%'"></dd>
            </div>
        </dl>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200/90 bg-slate-50/90 px-6 py-4">
        <button type="button" class="btn-outline-brand-glow min-h-[2.75rem] px-5 text-sm font-semibold" @click="relatorioModal = null">Fechar</button>
    </div>
</x-modal-frame>
