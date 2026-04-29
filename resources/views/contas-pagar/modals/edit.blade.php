<x-modal-frame open-when="pagarModal === 'edit'" close-with="pagarModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Editar conta a pagar</h4>
                <p class="text-xs text-slate-500">Atualiza o registo remoto quando existir referência de sincronização</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="pagarModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <form method="POST" class="max-h-[min(80vh,720px)] overflow-y-auto px-6 py-5" x-bind:action="'{{ url('contas-pagar') }}/' + (formPagar.id || '')">
        @csrf
        @method('PUT')
        <div class="space-y-5">
            <div class="grid grid-cols-1 gap-x-3 gap-y-4 sm:grid-cols-2 sm:gap-x-4">
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Fornecedor <span class="text-red-600">*</span></label>
                    <input name="fornecedor" type="text" x-model="formPagar.fornecedor" required maxlength="160" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Nº documento / NF</label>
                    <input name="document_number" type="text" x-model="formPagar.document_number" maxlength="64" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">CPF/CNPJ fornecedor</label>
                    <input name="supplier_document" type="text" x-model="formPagar.supplier_document" maxlength="20" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Descrição <span class="text-red-600">*</span></label>
                    <input name="descricao" type="text" x-model="formPagar.descricao" required maxlength="255" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Observações</label>
                    <textarea name="notes" rows="2" maxlength="5000" x-model="formPagar.notes" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none"></textarea>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Valor bruto R$ <span class="text-red-600">*</span></label>
                    <input id="cp-edit-valor" name="valor" type="text" inputmode="decimal" placeholder="0,00" x-model="formPagar.valor" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Desconto R$</label>
                    <input id="cp-edit-disc" name="discount_amount" type="text" inputmode="decimal" placeholder="0,00" x-model="formPagar.discount_amount" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Juros / multa R$</label>
                    <input id="cp-edit-int" name="interest_amount" type="text" inputmode="decimal" placeholder="0,00" x-model="formPagar.interest_amount" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Data de vencimento <span class="text-red-600">*</span></label>
                    <input name="data_vencimento" type="date" x-model="formPagar.data_vencimento" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Status <span class="text-red-600">*</span></label>
                    <select name="status" x-model="formPagar.status" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="Pago">Pago</option>
                        <option value="Pendente">Pendente</option>
                        <option value="Vencido">Vencido</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Categoria <span class="text-red-600">*</span></label>
                    <select name="categoria" x-model="formPagar.categoria" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="Serviço">Serviço</option>
                        <option value="Produto">Produto</option>
                        <option value="Outro">Outro</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Data de pagamento</label>
                    <input name="data_pagamento" type="date" x-model="formPagar.data_pagamento" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Meio de pagamento</label>
                    <select name="payment_method" x-model="formPagar.payment_method" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="">—</option>
                        <option value="PIX">PIX</option>
                        <option value="TED">TED</option>
                        <option value="DOC">DOC</option>
                        <option value="Boleto">Boleto</option>
                        <option value="Cartão">Cartão</option>
                        <option value="Dinheiro">Dinheiro</option>
                        <option value="Outro">Outro</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
            <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="pagarModal = null">Cancelar</button>
            <button type="submit" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold">Salvar alterações</button>
        </div>
    </form>
</x-modal-frame>
