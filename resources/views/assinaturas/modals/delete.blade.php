<x-modal-frame open-when="assinaturaModal === 'delete'" close-with="assinaturaModal = null" max-class="max-w-lg">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-red-50 ring-1 ring-red-200/80">
                <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-red-900">Excluir assinatura</h4>
                <p class="text-xs text-red-600/90">Esta ação não pode ser desfeita</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="assinaturaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="px-6 py-5 text-sm text-slate-600">
        <p>Tem certeza que deseja excluir a assinatura <strong class="text-slate-900" x-text="formAssinatura.client_name ? ('de ' + formAssinatura.client_name) : ('#' + String(formAssinatura.id || '').padStart(4, '0'))"></strong>? Os dados serão removidos permanentemente.</p>
    </div>
    <form method="POST" class="flex flex-wrap justify-end gap-3 border-t border-slate-200/90 bg-slate-50/90 px-6 py-4" x-bind:action="'{{ url('/assinaturas') }}/' + (formAssinatura.id || '')">
        @csrf
        @method('DELETE')
        <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="assinaturaModal = null">Cancelar</button>
        <button type="submit" class="inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl border-0 bg-red-600 px-5 text-sm font-semibold text-white shadow-lg shadow-red-600/30 hover:bg-red-700">Excluir definitivamente</button>
    </form>
</x-modal-frame>
