<x-modal-frame open-when="modal === 'edit'" close-with="modal = null" max-class="max-w-2xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 bg-gradient-to-b from-white to-slate-50/40 px-6 py-5">
        <div class="flex min-w-0 flex-1 items-start gap-4">
            <span class="app-modal-icon-tile h-12 w-12 shrink-0" aria-hidden="true">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </span>
            <div class="min-w-0 pt-0.5">
                <h4 class="text-lg font-semibold tracking-tight text-blue-950">Editar cobrança</h4>
                <p class="mt-1 text-xs font-medium text-slate-500">Altere os dados e salve para aplicar</p>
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
    <div class="px-6 py-5 text-sm leading-relaxed text-slate-600">
        <p>Formulário para editar a cobrança selecionada.</p>
    </div>
    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200/90 bg-slate-50/90 px-6 py-4">
        <button
            type="button"
            class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-400"
            @click="modal = null"
        >
            Cancelar
        </button>
        <button
            type="button"
            class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold"
            @click="modal = null"
        >
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            Salvar alterações
        </button>
    </div>
</x-modal-frame>
