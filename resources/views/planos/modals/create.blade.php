<x-modal-frame open-when="planoModal === 'create'" close-with="planoModal = null" max-class="max-w-lg">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Novo plano</h4>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700" @click="planoModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <form method="POST" action="{{ route('planos.store') }}" class="max-h-[min(80vh,720px)] overflow-y-auto px-6 py-5">
        @csrf
        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600" for="pl-create-nome">Nome <span class="text-red-600">*</span></label>
                <input id="pl-create-nome" name="nome" type="text" value="{{ old('nome') }}" required maxlength="160" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600" for="pl-create-description">Descrição</label>
                <textarea id="pl-create-description" name="description" rows="3" maxlength="2000" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">{{ old('description') }}</textarea>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600" for="pl-create-sku">SKU</label>
                <input id="pl-create-sku" name="sku" type="text" value="{{ old('sku') }}" maxlength="120" placeholder="Opcional, único na sua conta" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600" for="pl-create-tipo">Periodicidade <span class="text-red-600">*</span></label>
                <select id="pl-create-tipo" name="tipo" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                    <option value="semanal" @selected(old('tipo') === 'semanal')>Semanal</option>
                    <option value="mensal" @selected(old('tipo', 'mensal') === 'mensal')>Mensal</option>
                    <option value="anual" @selected(old('tipo') === 'anual')>Anual</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600" for="pl-create-valor">Valor em R$ <span class="text-red-600">*</span></label>
                <input id="pl-create-valor" name="valor" type="number" step="0.01" min="0" value="{{ old('valor') }}" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            </div>
            <div class="space-y-3 rounded-xl border border-slate-200/80 bg-slate-50/60 p-4" x-data="{ showAdhesion: {{ old('has_adhesion_fee') ? 'true' : 'false' }}, delayMode: @js(old('first_payment_delay_mode', \App\Models\Plano::FIRST_PAYMENT_DELAY_NONE)) }">
                <input type="hidden" name="has_adhesion_fee" :value="showAdhesion ? 1 : 0" />
                <label class="flex cursor-pointer items-start gap-2 text-sm text-slate-800">
                    <input type="checkbox" class="mt-0.5 rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]" :checked="showAdhesion" @change="showAdhesion = $event.target.checked" />
                    <span>Este plano terá taxa de adesão</span>
                </label>
                <div x-show="showAdhesion" x-cloak class="space-y-3 pl-1">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="pl-create-adhesion">Valor da taxa de adesão (R$) <span class="text-red-600">*</span></label>
                        <input id="pl-create-adhesion" name="adhesion_fee" type="number" step="0.01" min="0.01" value="{{ old('adhesion_fee') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="pl-create-delay">Primeira mensalidade (vencimento)</label>
                        <select id="pl-create-delay" name="first_payment_delay_mode" x-model="delayMode" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            <option value="{{ \App\Models\Plano::FIRST_PAYMENT_DELAY_NONE }}">Sem regra extra (definir na cobrança)</option>
                            <option value="{{ \App\Models\Plano::FIRST_PAYMENT_DELAY_30_DAYS }}">30 dias após a emissão</option>
                            <option value="{{ \App\Models\Plano::FIRST_PAYMENT_DELAY_CUSTOM }}">Personalizar data da primeira mensalidade</option>
                        </select>
                    </div>
                    <div x-show="delayMode === '{{ \App\Models\Plano::FIRST_PAYMENT_DELAY_CUSTOM }}'" x-cloak>
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="pl-create-first-date">Data da primeira mensalidade</label>
                        <input id="pl-create-first-date" name="first_payment_custom_date" type="date" value="{{ old('first_payment_custom_date') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="pl-create-redirect">URL após confirmação de pagamento (opcional)</label>
                    <input id="pl-create-redirect" name="redirect_after_payment_url" type="url" value="{{ old('redirect_after_payment_url') }}" maxlength="2048" placeholder="https://seusite.com.br/obrigado" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600" for="pl-create-status">Status <span class="text-red-600">*</span></label>
                <select id="pl-create-status" name="status" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                    <option value="ativo" @selected(old('status', 'ativo') === 'ativo')>Ativo</option>
                    <option value="inativo" @selected(old('status') === 'inativo')>Inativo</option>
                </select>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
            <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="planoModal = null">Cancelar</button>
            <button type="submit" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold">Salvar plano</button>
        </div>
    </form>
</x-modal-frame>
