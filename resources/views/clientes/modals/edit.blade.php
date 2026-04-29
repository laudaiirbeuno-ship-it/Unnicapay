<x-modal-frame open-when="clientModal === 'edit'" close-with="clientModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Editar cliente</h4>
                <p class="text-xs text-slate-500">Atualize os dados do cadastro</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="clientModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <form method="POST" class="max-h-[min(80vh,720px)] overflow-y-auto px-6 py-5" x-bind:action="'{{ url('/clientes') }}/' + (formCliente.id || '')">
        @csrf
        @method('PUT')
        <div class="space-y-5">
            <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
                <span class="app-report-strip-icon h-9 w-9 shrink-0">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </span>
                <span class="text-sm font-semibold tracking-tight text-blue-950">Dados pessoais</span>
            </div>
            <div class="grid grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Nome <span class="text-red-600">*</span></label>
                    <input name="name" type="text" x-model="formCliente.name" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">CPF/CNPJ</label>
                    <input name="document" type="text" x-model="formCliente.document" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">WhatsApp</label>
                    <input name="phone" type="text" x-model="formCliente.phone" placeholder="Ex.: 11987654321" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    <p class="mt-1 text-[11px] text-slate-500">Atualize este campo para corrigir o destino das mensagens de cobrança.</p>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">E-mail</label>
                    <input name="email" type="email" x-model="formCliente.email" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
            </div>

            <div class="border-t border-slate-200/90 pt-5">
                <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
                    <span class="app-report-strip-icon h-9 w-9 shrink-0">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    <span class="text-sm font-semibold tracking-tight text-blue-950">Endereço</span>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Logradouro</label>
                    <input name="street" type="text" x-model="formCliente.street" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Número</label>
                    <input name="number" type="text" x-model="formCliente.number" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Complemento</label>
                    <input name="complement" type="text" x-model="formCliente.complement" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Bairro</label>
                    <input name="neighborhood" type="text" x-model="formCliente.neighborhood" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">CEP</label>
                    <input name="zip_code" type="text" x-model="formCliente.zip_code" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Cidade</label>
                    <input name="city" type="text" x-model="formCliente.city" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">UF</label>
                    <input name="state" type="text" maxlength="2" x-model="formCliente.state" class="w-full uppercase rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-500">País</label>
                    <input type="text" value="Brasil" readonly tabindex="-1" class="w-full cursor-default rounded-lg border border-dashed border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600" />
                </div>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
            <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="clientModal = null">Cancelar</button>
            <button type="submit" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold">Salvar alterações</button>
        </div>
    </form>
</x-modal-frame>
