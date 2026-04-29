<x-modal-frame open-when="produtoModal === 'show'" close-with="produtoModal = null" max-class="max-w-lg">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Detalhes do produto</h4>
                <p class="text-xs text-slate-500"><span x-text="formProduto.nome || 'Produto'"></span></p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="produtoModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="max-h-[min(70vh,560px)] space-y-3 overflow-y-auto px-6 py-5 text-sm text-slate-700">
        <p><span class="font-medium text-slate-900">ID local:</span> <span x-text="'#' + String(formProduto.id || '').padStart(4, '0')"></span></p>
        <p><span class="font-medium text-slate-900">Descrição:</span> <span class="whitespace-pre-wrap" x-text="formProduto.description || '—'"></span></p>
        <p><span class="font-medium text-slate-900">SKU:</span> <span x-text="formProduto.sku || '—'"></span></p>
        <p><span class="font-medium text-slate-900">Periodicidade:</span> <span x-text="formProduto.tipo_label || '—'"></span></p>
        <p><span class="font-medium text-slate-900">Valor:</span> <span x-text="formProduto.valor ? ('R$ ' + Number(formProduto.valor).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })) : '—'"></span></p>
        <p><span class="font-medium text-slate-900">Taxa de adesão:</span> <span x-text="formProduto.has_adhesion_fee && formProduto.adhesion_fee ? ('R$ ' + Number(formProduto.adhesion_fee).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })) : 'Não'"></span></p>
        <p><span class="font-medium text-slate-900">Primeira mensalidade:</span> <span x-text="formProduto.first_payment_delay_label || '—'"></span></p>
        <p class="break-all"><span class="font-medium text-slate-900">URL após pagamento:</span> <span class="font-mono text-xs" x-text="formProduto.redirect_after_payment_url || '—'"></span></p>
        <p><span class="font-medium text-slate-900">Status:</span> <span x-text="formProduto.status === 'ativo' ? 'Ativo' : (formProduto.status === 'inativo' ? 'Inativo' : '—')"></span></p>
        <p class="break-all"><span class="font-medium text-slate-900">UUID na integração:</span> <span class="font-mono text-xs" x-text="formProduto.clientbase_product_uuid || '—'"></span></p>
        <p><span class="font-medium text-slate-900">Data de criação:</span> <span x-text="formProduto.created_at || '—'"></span></p>
    </div>
    <div class="flex justify-end border-t border-slate-200/90 bg-slate-50/90 px-6 py-4">
        <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="produtoModal = null">Fechar</button>
    </div>
</x-modal-frame>
