<x-modal-frame open-when="pagarModal === 'create'" close-with="pagarModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-1a2 2 0 00-2-2H9a2 2 0 00-2 2v1z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Nova conta a pagar</h4>
                <p class="text-xs text-slate-500">Fornecedor, valores, documentos e vencimento</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700" @click="pagarModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <form method="POST" action="{{ route('contas-pagar.store') }}" class="max-h-[min(80vh,720px)] overflow-y-auto px-6 py-5">
        @csrf
        <div class="space-y-5">
            <div class="grid grid-cols-1 gap-x-3 gap-y-4 sm:grid-cols-2 sm:gap-x-4">
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-forn">Fornecedor <span class="text-red-600">*</span></label>
                    <input id="cp-create-forn" name="fornecedor" type="text" value="{{ old('fornecedor') }}" required maxlength="160" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-doc">Nº documento / NF</label>
                    <input id="cp-create-doc" name="document_number" type="text" value="{{ old('document_number') }}" maxlength="64" placeholder="NF, boleto, fatura…" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-sup-doc">CPF/CNPJ do fornecedor</label>
                    <input id="cp-create-sup-doc" name="supplier_document" type="text" inputmode="numeric" autocomplete="off" value="{{ old('supplier_document') }}" maxlength="20" placeholder="Apenas números" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-desc">Descrição <span class="text-red-600">*</span></label>
                    <input id="cp-create-desc" name="descricao" type="text" value="{{ old('descricao') }}" required maxlength="255" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-notes">Observações</label>
                    <textarea id="cp-create-notes" name="notes" rows="2" maxlength="5000" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">{{ old('notes') }}</textarea>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-valor">Valor bruto R$ <span class="text-red-600">*</span></label>
                    <input id="cp-create-valor" name="valor" type="text" inputmode="decimal" placeholder="0,00" value="{{ old('valor') }}" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-disc">Desconto R$</label>
                    <input id="cp-create-disc" name="discount_amount" type="text" inputmode="decimal" placeholder="0,00" value="{{ old('discount_amount', '0') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-int">Juros / multa R$</label>
                    <input id="cp-create-int" name="interest_amount" type="text" inputmode="decimal" placeholder="0,00" value="{{ old('interest_amount', '0') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-venc">Data de vencimento <span class="text-red-600">*</span></label>
                    <input id="cp-create-venc" name="data_vencimento" type="date" value="{{ old('data_vencimento') }}" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-status">Status <span class="text-red-600">*</span></label>
                    <select id="cp-create-status" name="status" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="Pago" @selected(old('status') === 'Pago')>Pago</option>
                        <option value="Pendente" @selected(old('status', 'Pendente') === 'Pendente')>Pendente</option>
                        <option value="Vencido" @selected(old('status') === 'Vencido')>Vencido</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-cat">Categoria <span class="text-red-600">*</span></label>
                    <select id="cp-create-cat" name="categoria" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="Serviço" @selected(old('categoria', 'Outro') === 'Serviço')>Serviço</option>
                        <option value="Produto" @selected(old('categoria') === 'Produto')>Produto</option>
                        <option value="Outro" @selected(old('categoria', 'Outro') === 'Outro')>Outro</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-paid">Data de pagamento</label>
                    <input id="cp-create-paid" name="data_pagamento" type="date" value="{{ old('data_pagamento') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cp-create-pm">Meio de pagamento</label>
                    <select id="cp-create-pm" name="payment_method" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="" @selected(old('payment_method') === null || old('payment_method') === '')>—</option>
                        <option value="PIX" @selected(old('payment_method') === 'PIX')>PIX</option>
                        <option value="TED" @selected(old('payment_method') === 'TED')>TED</option>
                        <option value="DOC" @selected(old('payment_method') === 'DOC')>DOC</option>
                        <option value="Boleto" @selected(old('payment_method') === 'Boleto')>Boleto</option>
                        <option value="Cartão" @selected(old('payment_method') === 'Cartão')>Cartão</option>
                        <option value="Dinheiro" @selected(old('payment_method') === 'Dinheiro')>Dinheiro</option>
                        <option value="Outro" @selected(old('payment_method') === 'Outro')>Outro</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
            <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="pagarModal = null">Cancelar</button>
            <button type="submit" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold">Salvar conta</button>
        </div>
    </form>
</x-modal-frame>
