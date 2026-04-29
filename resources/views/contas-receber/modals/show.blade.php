<x-modal-frame open-when="contaModal === 'show'" close-with="contaModal = null" max-class="max-w-lg">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Detalhes da conta</h4>
                <p class="text-xs text-slate-500">Conta a receber <span x-text="'#' + String(formConta.id || '').padStart(4, '0')"></span></p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="contaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="space-y-3 px-6 py-5 text-sm text-slate-700">
        <p><span class="font-medium text-slate-900">Cliente:</span> <span x-text="formConta.client_name || '—'"></span></p>
        <p><span class="font-medium text-slate-900">Descrição:</span> <span x-text="formConta.descricao || '—'"></span></p>
        <p><span class="font-medium text-slate-900">Valor:</span> <span x-text="formConta.valor ? ('R$ ' + Number(formConta.valor).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })) : '—'"></span></p>
        <p><span class="font-medium text-slate-900">Vencimento:</span> <span x-text="formConta.data_vencimento ? new Date(formConta.data_vencimento + 'T12:00:00').toLocaleDateString('pt-BR') : '—'"></span></p>
        <p><span class="font-medium text-slate-900">Status:</span> <span x-text="formConta.status || '—'"></span></p>
        <p><span class="font-medium text-slate-900">Forma de pagamento:</span> <span x-text="formConta.forma_pagamento || '—'"></span></p>
        <p><span class="font-medium text-slate-900">Data de pagamento:</span> <span x-text="formConta.data_pagamento ? new Date(formConta.data_pagamento + 'T12:00:00').toLocaleDateString('pt-BR') : '—'"></span></p>
    </div>
    <div class="flex justify-end border-t border-slate-200/90 bg-slate-50/90 px-6 py-4">
        <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="contaModal = null">Fechar</button>
    </div>
</x-modal-frame>
