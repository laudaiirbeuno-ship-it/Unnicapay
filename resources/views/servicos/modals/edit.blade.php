<x-modal-frame open-when="servicoModal === 'edit'" close-with="servicoModal = null" max-class="max-w-lg">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Editar serviço</h4>
                <p class="text-xs text-slate-500">Sincroniza com PATCH na API remota se houver UUID</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="servicoModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <form method="POST" class="max-h-[min(80vh,720px)] overflow-y-auto px-6 py-5" x-bind:action="'{{ url('servicos') }}/' + (formServico.id || '')">
        @csrf
        @method('PUT')
        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Nome <span class="text-red-600">*</span></label>
                <input name="nome" type="text" x-model="formServico.nome" required maxlength="160" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Descrição</label>
                <textarea name="description" rows="3" maxlength="2000" x-model="formServico.description" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none"></textarea>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">SKU</label>
                <input name="sku" type="text" x-model="formServico.sku" maxlength="120" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Duração estimada (minutos)</label>
                <input name="duracao_estimada_minutos" type="number" min="1" max="43200" x-model="formServico.duracao_estimada_minutos" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Valor em R$ <span class="text-red-600">*</span></label>
                <input name="valor" type="number" step="0.01" min="0" x-model="formServico.valor" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
            <div class="space-y-3 rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                <input type="hidden" name="has_adhesion_fee" :value="formServico.has_adhesion_fee ? 1 : 0" />
                <label class="flex cursor-pointer items-start gap-2 text-sm text-slate-800">
                    <input type="checkbox" class="mt-0.5 rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]" :checked="formServico.has_adhesion_fee" @change="formServico.has_adhesion_fee = $event.target.checked" />
                    <span>Este serviço terá taxa de adesão</span>
                </label>
                <div x-show="formServico.has_adhesion_fee" x-cloak class="space-y-3 pl-1">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Valor da taxa de adesão (R$) <span class="text-red-600">*</span></label>
                        <input name="adhesion_fee" type="number" step="0.01" min="0.01" x-model="formServico.adhesion_fee" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Primeira mensalidade (vencimento)</label>
                        <select name="first_payment_delay_mode" x-model="formServico.first_payment_delay_mode" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            <option value="{{ \App\Models\Servico::FIRST_PAYMENT_DELAY_NONE }}">Sem regra extra (definir na cobrança)</option>
                            <option value="{{ \App\Models\Servico::FIRST_PAYMENT_DELAY_30_DAYS }}">30 dias após a emissão</option>
                            <option value="{{ \App\Models\Servico::FIRST_PAYMENT_DELAY_CUSTOM }}">Personalizar data da primeira mensalidade</option>
                        </select>
                    </div>
                    <div x-show="formServico.first_payment_delay_mode === '{{ \App\Models\Servico::FIRST_PAYMENT_DELAY_CUSTOM }}'" x-cloak>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Data da primeira mensalidade</label>
                        <input name="first_payment_custom_date" type="date" x-model="formServico.first_payment_custom_date" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">URL após confirmação de pagamento (opcional)</label>
                    <input name="redirect_after_payment_url" type="url" maxlength="2048" x-model="formServico.redirect_after_payment_url" placeholder="https://seusite.com.br/obrigado" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Status <span class="text-red-600">*</span></label>
                <select name="status" x-model="formServico.status" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                    <option value="ativo">Ativo</option>
                    <option value="inativo">Inativo</option>
                </select>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
            <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="servicoModal = null">Cancelar</button>
            <button type="submit" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold">Salvar alterações</button>
        </div>
    </form>
</x-modal-frame>
