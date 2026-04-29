<x-modal-frame open-when="cobrancaModal === 'create'" close-with="cobrancaModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Nova cobrança</h4>
                <p class="mt-0.5 text-xs text-slate-500">Preencha os dados abaixo para gerar uma nova cobrança para o cliente.</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700" @click="cobrancaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <form method="POST" action="{{ route('cobrancas.store') }}" class="max-h-[min(80vh,720px)] overflow-y-auto px-6 py-5">
        @csrf
        <div class="space-y-6">

            {{-- SEÇÃO 1: Informações Básicas --}}
            <div>
                <div class="flex items-center gap-2 mb-4">
                    <svg class="h-5 w-5 text-[var(--brand,#1d4ed8)] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <h3 class="text-sm font-semibold text-slate-900">Informações Básicas</h3>
                    <div class="flex-1 h-px bg-slate-200"></div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                    <div class="min-w-0 md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="ch-create-client">Cliente <span class="text-red-600">*</span></label>
                        <select id="ch-create-client" name="client_id" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            <option value="">Selecione…</option>
                            @foreach ($clientes as $c)
                                <option value="{{ $c->id }}" @if(request('cliente') == $c->id) selected @endif>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-0 md:col-span-2">
                        <div class="mb-1 flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5">
                            <label class="block text-xs font-medium text-slate-600" for="ch-create-title">Título/Descrição <span class="text-red-600">*</span></label>
                            <button type="button" class="text-[11px] font-medium text-[var(--brand,#1d4ed8)] hover:underline" x-show="titleLockedFromPlano" x-cloak @click="unlockCreateTitle()">Editar título manualmente</button>
                        </div>
                        <input id="ch-create-title" name="title" type="text" x-model="formCobranca.title" :readonly="titleLockedFromPlano" placeholder="Ex: Mensalidade Premium" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" :class="titleLockedFromPlano ? 'bg-slate-50 text-slate-700' : ''" />
                    </div>
                    <div class="min-w-0 md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="ch-create-bill-desc">Descrição na Fatura</label>
                        <input id="ch-create-bill-desc" name="billing_description" type="text" x-model="formCobranca.billing_description" placeholder="Ex: Assinatura Premium - Janeiro" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                    <div class="min-w-0 md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="ch-create-desc">Descrição Interna</label>
                        <textarea id="ch-create-desc" name="description" rows="2" placeholder="Detalhes para controle interno..." class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none"></textarea>
                    </div>
                    <div class="min-w-0 md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="ch-create-msg">Mensagem ao Cliente</label>
                        <textarea id="ch-create-msg" name="message" rows="2" placeholder="Mensagem personalizada que o cliente verá..." class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none"></textarea>
                    </div>
                </div>
            </div>

            {{-- SEÇÃO 2: Valores --}}
            <div>
                <div class="flex items-center gap-2 mb-4">
                    <svg class="h-5 w-5 text-[var(--brand,#1d4ed8)] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <h3 class="text-sm font-semibold text-slate-900">Valores</h3>
                    <div class="flex-1 h-px bg-slate-200"></div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Valor cobrado (R$) <span class="text-red-600">*</span></label>
                        <input id="ch-create-amount" name="amount" x-model="installmentSimulator.amount" type="text" inputmode="decimal" placeholder="0,00" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                    <div class="min-w-0" x-show="formCobranca.charge_kind === 'recorrente' || formCobranca.charge_kind === 'parcelamento' || formCobranca.charge_kind === 'carne'" x-cloak>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Quantidade</label>
                        <input id="ch-create-qty" name="quantity" type="number" min="1" value="1" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                    <div class="min-w-0" x-show="formCobranca.charge_kind === 'recorrente' || formCobranca.charge_kind === 'parcelamento' || formCobranca.charge_kind === 'carne'" x-cloak>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Qtd. Padrão</label>
                        <input id="ch-create-qty-def" name="quantity_default" type="number" min="1" value="1" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Status <span class="text-red-600">*</span></label>
                        <select id="ch-create-status" name="status" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            <option value="Pendente" selected>Pendente</option>
                            <option value="Pago">Pago</option>
                            <option value="Vencido">Vencido</option>
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Categoria</label>
                        <select id="ch-create-cat" name="category" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            <option value="">Selecione uma categoria</option>
                            <option value="Mensalidade">Mensalidade</option>
                            <option value="Assinatura">Assinatura</option>
                            <option value="Serviço">Serviço</option>
                            <option value="Produto">Produto</option>
                            <option value="Consultoria">Consultoria</option>
                            <option value="Honorários">Honorários</option>
                            <option value="Licença">Licença</option>
                            <option value="Manutenção">Manutenção</option>
                            <option value="Instalação">Instalação</option>
                            <option value="Suporte">Suporte</option>
                            <option value="Taxa">Taxa</option>
                            <option value="Outros">Outros</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- SEÇÃO 3: Datas --}}
            <div>
                <div class="flex items-center gap-2 mb-4">
                    <svg class="h-5 w-5 text-[var(--brand,#1d4ed8)] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <h3 class="text-sm font-semibold text-slate-900">Datas</h3>
                    <div class="flex-1 h-px bg-slate-200"></div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-x-3 gap-y-4 sm:gap-x-4">
                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Emissão <span class="text-red-600">*</span></label>
                        <input id="ch-create-issued" name="issued_at" type="date" x-model="formCobranca.issued_at" @change="syncCreateChargeDueFromDelay()" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Vencimento <span class="text-red-600">*</span></label>
                        <input id="ch-create-due" name="due_date" type="date" x-model="formCobranca.due_date" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                </div>
            </div>

            {{-- SEÇÃO 4: Tipo de Cobrança --}}
            <div>
                <div class="flex items-center gap-2 mb-4">
                    <svg class="h-5 w-5 text-[var(--brand,#1d4ed8)] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <h3 class="text-sm font-semibold text-slate-900">Tipo de Cobrança</h3>
                    <div class="flex-1 h-px bg-slate-200"></div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Tipo</label>
                        <select name="charge_kind" x-model="formCobranca.charge_kind" @change="onChargeKindChanged($event.target.value)" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            @forelse ($enabledChargeTypes as $chargeType)
                                <option value="{{ $chargeType }}">{{ $chargeTypeLabels[$chargeType] ?? $chargeType }}</option>
                            @empty
                                <option value="" disabled selected>Nenhum tipo ativo</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="min-w-0" x-show="['recorrente', 'parcelamento', 'carne', 'crediario'].includes(formCobranca.charge_kind)" x-cloak>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Produto do catálogo <span class="text-red-600">*</span></label>
                        <select name="produto_id" x-model="selectedProdutoId" @change="applySelectedProduto()" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            <option value="">Selecione...</option>
                            <template x-for="produto in produtosCatalog" :key="`produto-${produto.id}`">
                                <option :value="String(produto.id)" x-text="`${produto.nome} · R$ ${Number(produto.valor || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`"></option>
                            </template>
                        </select>
                    </div>
                    <div class="min-w-0" x-show="formCobranca.charge_kind === 'recorrente' || formCobranca.charge_kind === 'parcelamento' || formCobranca.charge_kind === 'carne' || formCobranca.charge_kind === 'crediario'" x-cloak>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Frequência</label>
                        <select name="recurrence_frequency" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            <option value="monthly">Mensal</option>
                            <option value="quarterly">Trimestral</option>
                            <option value="yearly">Anual</option>
                        </select>
                    </div>
                    <div class="min-w-0" x-show="formCobranca.charge_kind === 'recorrente' || formCobranca.charge_kind === 'parcelamento' || formCobranca.charge_kind === 'carne' || formCobranca.charge_kind === 'crediario'" x-cloak>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Parcelas/Ciclos</label>
                        <input name="recurrence_total_cycles" x-model="formCobranca.recurrence_total_cycles" type="number" min="1" max="240" value="12" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                </div>
            </div>

            {{-- Taxa de adesão, primeira mensalidade e URL pós-pagamento --}}
            <div class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-4 space-y-4">
                <div class="flex items-center gap-2 mb-1">
                    <svg class="h-5 w-5 text-[var(--brand,#1d4ed8)] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <h3 class="text-sm font-semibold text-slate-900">Taxa de adesão e redirecionamento</h3>
                </div>
                <input type="hidden" name="charge_has_adhesion_fee" :value="formCobranca.charge_has_adhesion_fee ? 1 : 0" />
                <label class="flex cursor-pointer items-start gap-2 text-sm text-slate-800">
                    <input type="checkbox" class="mt-0.5 rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]" :checked="formCobranca.charge_has_adhesion_fee" @change="formCobranca.charge_has_adhesion_fee = $event.target.checked" />
                    <span>Esta cobrança terá taxa de adesão (valor cobrado na primeira vez, além do valor principal)</span>
                </label>
                <div x-show="formCobranca.charge_has_adhesion_fee" x-cloak class="max-w-md">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="ch-create-first-amount">Valor da taxa de adesão (R$) <span class="text-red-600">*</span></label>
                    <input id="ch-create-first-amount" name="first_amount" type="text" inputmode="decimal" x-model="formCobranca.first_amount" placeholder="0,00" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div x-show="['recorrente', 'parcelamento', 'carne', 'crediario'].includes(formCobranca.charge_kind)" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="min-w-0 md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="ch-create-delay-mode">Primeira mensalidade / vencimento</label>
                        <select id="ch-create-delay-mode" name="first_payment_delay_mode" x-model="formCobranca.first_payment_delay_mode" @change="syncCreateChargeDueFromDelay()" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            <option value="{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_NONE }}">Definir manualmente (campo vencimento acima)</option>
                            <option value="{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_30_DAYS }}">30 dias após a emissão</option>
                            <option value="{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_CUSTOM }}">Personalizar data da primeira mensalidade</option>
                        </select>
                    </div>
                    <div class="min-w-0 md:col-span-2" x-show="formCobranca.first_payment_delay_mode === '{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_CUSTOM }}'" x-cloak>
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="ch-create-first-pay-date">Data da primeira mensalidade</label>
                        <input id="ch-create-first-pay-date" name="first_payment_custom_date" type="date" x-model="formCobranca.first_payment_custom_date" @change="syncCreateChargeDueFromDelay()" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                </div>
                <div class="min-w-0 md:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="ch-create-custom-url">URL após confirmação de pagamento (opcional)</label>
                    <input id="ch-create-custom-url" name="custom_output_url" type="url" maxlength="2048" x-model="formCobranca.custom_output_url" placeholder="https://seusite.com.br/obrigado" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    <p class="mt-1 text-[11px] text-slate-500">O cliente pode ser direcionado para esta URL após o pagamento confirmado (integração).</p>
                </div>
            </div>

            {{-- SEÇÃO 5: Meio de Pagamento --}}
            <div>
                <div class="flex items-center gap-2 mb-4">
                    <svg class="h-5 w-5 text-[var(--brand,#1d4ed8)] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h4m4 0h4M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <h3 class="text-sm font-semibold text-slate-900">Meio de Pagamento</h3>
                    <div class="flex-1 h-px bg-slate-200"></div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Selecione um meio <span class="text-red-600">*</span></label>
                    <select id="ch-create-pm" name="payment_method" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        @forelse ($enabledChargeMethods as $method)
                            <option value="{{ $method }}">{{ $chargeMethodLabels[$method] ?? $method }}</option>
                        @empty
                            <option value="" disabled selected>Nenhum meio ativo</option>
                        @endforelse
                    </select>
                </div>
            </div>

            @if (! empty($offerClientBase))
                <input type="hidden" name="sync_clientbase" value="1" />
            @endif
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
            <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="cobrancaModal = null">Cancelar</button>
            <button 
                type="submit" 
                class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold"
            >Salvar cobrança</button>
        </div>
    </form>
</x-modal-frame>
