<x-modal-frame open-when="contaModal === 'create'" close-with="contaModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Nova conta a receber</h4>
                <p class="text-xs text-slate-500">Registre valor, vencimento e forma de pagamento</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700" @click="contaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <form method="POST" action="{{ route('contas-receber.store') }}" class="max-h-[min(80vh,720px)] overflow-y-auto px-6 py-5">
        @csrf
        <div class="space-y-5">
            <div class="grid grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cr-create-client">Cliente</label>
                    <select id="cr-create-client" name="client_id" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="">— Opcional —</option>
                        @foreach ($clientes as $cl)
                            <option value="{{ $cl->id }}" @selected(old('client_id') == $cl->id)>{{ $cl->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cr-create-desc">Descrição <span class="text-red-600">*</span></label>
                    <input id="cr-create-desc" name="descricao" type="text" value="{{ old('descricao') }}" required maxlength="255" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cr-create-valor">Valor (R$) <span class="text-red-600">*</span></label>
                    <input id="cr-create-valor" name="valor" type="text" inputmode="decimal" placeholder="0,00" value="{{ old('valor') }}" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cr-create-venc">Data de vencimento <span class="text-red-600">*</span></label>
                    <input id="cr-create-venc" name="data_vencimento" type="date" value="{{ old('data_vencimento') }}" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cr-create-status">Status <span class="text-red-600">*</span></label>
                    <select id="cr-create-status" name="status" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="Pago" @selected(old('status') === 'Pago')>Pago</option>
                        <option value="Pendente" @selected(old('status', 'Pendente') === 'Pendente')>Pendente</option>
                        <option value="Vencido" @selected(old('status') === 'Vencido')>Vencido</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cr-create-pm">Forma de pagamento</label>
                    <select id="cr-create-pm" name="forma_pagamento" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="PIX" @selected(old('forma_pagamento', 'PIX') === 'PIX')>PIX</option>
                        <option value="Boleto" @selected(old('forma_pagamento') === 'Boleto')>Boleto</option>
                        <option value="Cartão" @selected(old('forma_pagamento') === 'Cartão')>Cartão</option>
                    </select>
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="cr-create-paid">Data de pagamento</label>
                    <input id="cr-create-paid" name="data_pagamento" type="date" value="{{ old('data_pagamento') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
            <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="contaModal = null">Cancelar</button>
            <button type="submit" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold">Salvar conta</button>
        </div>
    </form>
</x-modal-frame>
