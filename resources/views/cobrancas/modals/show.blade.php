<x-modal-frame open-when="cobrancaModal === 'show'" close-with="cobrancaModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Cobrança</h4>
                <p class="text-xs text-slate-500">Detalhes do lançamento</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="cobrancaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="max-h-[min(80vh,720px)] space-y-6 overflow-y-auto px-6 py-5 text-sm">
        {{-- Status e Título --}}
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium" 
                        :class="{
                            'bg-emerald-100 text-emerald-800': formCobranca.status === 'active' || formCobranca.status === 'Pago',
                            'bg-amber-100 text-amber-800': formCobranca.status === 'pending' || formCobranca.status === 'Pendente',
                            'bg-red-100 text-red-800': formCobranca.status === 'expired' || formCobranca.status === 'Vencido'
                        }"
                        x-text="formCobranca.status === 'active' ? 'Ativo' : (formCobranca.status === 'pending' ? 'Pendente' : formCobranca.status)">
                    </span>
                    <span class="text-xs text-slate-400 font-mono" x-text="formCobranca.uuid || formCobranca.id"></span>
                </div>
                <div class="flex items-center gap-4 text-right">
                    <div x-show="formCobranca.open_count > 0">
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Acessos</p>
                        <p class="text-xs font-bold text-blue-600" x-text="formCobranca.open_count"></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Criado em</p>
                        <p class="text-xs font-medium text-slate-700" x-text="formCobranca.created_at ? new Date(formCobranca.created_at).toLocaleDateString('pt-BR') : (formCobranca.issued_at ? new Date(formCobranca.issued_at + 'T12:00:00').toLocaleDateString('pt-BR') : '—')"></p>
                    </div>
                </div>
            </div>

        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-3 gap-y-4">
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Título do Link</dt>
                <dd class="mt-0.5 font-bold text-blue-950 text-lg" x-text="formCobranca.title || 'Cobrança #'+formCobranca.id"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2" x-show="formCobranca.billing_description">
                <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Descrição na Fatura</dt>
                <dd class="mt-0.5 text-slate-700 font-medium" x-text="formCobranca.billing_description"></dd>
            </div>
            <div class="min-w-0 sm:col-span-2" x-show="formCobranca.message">
                <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Mensagem ao Cliente</dt>
                <dd class="mt-0.5 text-slate-600 italic" x-text="formCobranca.message"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Valor Total</dt>
                <dd class="mt-0.5 font-bold text-slate-900" x-text="'R$ ' + Number(formCobranca.amount || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 })"></dd>
            </div>
            <div class="min-w-0" x-show="formCobranca.first_amount">
                <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Valor de Entrada</dt>
                <dd class="mt-0.5 font-bold text-emerald-600" x-text="'R$ ' + Number(formCobranca.first_amount || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 })"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Status</dt>
                <dd class="mt-0.5">
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium" 
                        :class="{
                            'bg-emerald-100 text-emerald-800': formCobranca.status === 'active' || formCobranca.status === 'Pago',
                            'bg-amber-100 text-amber-800': formCobranca.status === 'pending' || formCobranca.status === 'Pendente',
                            'bg-red-100 text-red-800': formCobranca.status === 'expired' || formCobranca.status === 'Vencido'
                        }"
                        x-text="formCobranca.status === 'active' ? 'Ativo' : (formCobranca.status === 'pending' ? 'Pendente' : formCobranca.status)">
                    </span>
                </dd>
            </div>
            <div class="min-w-0">
                <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Forma de pagamento</dt>
                <dd class="mt-0.5 text-slate-800 font-medium" x-text="formCobranca.payment_method || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Vencimento</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formCobranca.due_date ? new Date(formCobranca.due_date + 'T12:00:00').toLocaleDateString('pt-BR') : '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Quantidade</dt>
                <dd class="mt-0.5 text-slate-800" x-text="(formCobranca.quantity || 1) + (formCobranca.enable_customer_select_quantity ? ' (Editável)' : '')"></dd>
            </div>
            <div class="min-w-0" x-show="formCobranca.tags">
                <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Tags</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formCobranca.tags"></dd>
            </div>
            <div class="min-w-0" x-show="formCobranca.cupom">
                <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Cupom / Grupo</dt>
                <dd class="mt-0.5 text-slate-800 font-mono" x-text="formCobranca.cupom"></dd>
            </div>
        </dl>

        {{-- Detalhes do Produto --}}
        <div class="space-y-4 rounded-2xl border border-slate-200/60 p-5">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <h5 class="font-bold text-blue-950 uppercase tracking-tight text-xs">Configurações do Produto</h5>
            </div>
            <dl class="grid grid-cols-2 gap-x-4 gap-y-4">
                <div>
                    <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Tipo de Cobrança</dt>
                    <dd class="mt-1 font-semibold text-slate-700" x-text="formCobranca.charge_type === 'single' ? 'Pagamento Único' : (formCobranca.charge_type === 'recurrent' ? 'Recorrente' : '—')"></dd>
                </div>
                <div>
                    <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Meios de Pagamento</dt>
                    <dd class="mt-1 font-semibold text-slate-700 uppercase" x-text="formCobranca.payment_type ? formCobranca.payment_type.replace(/;/g, ', ') : (formCobranca.payment_method || '—')"></dd>
                </div>
                <div>
                    <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Frequência / Ciclos</dt>
                    <dd class="mt-1 font-semibold text-slate-700" x-text="(formCobranca.frequency === 'monthly' ? 'Mensal' : (formCobranca.frequency || 'Única')) + ' (' + (formCobranca.total_cycles || '1') + 'x)'"></dd>
                </div>
                <div>
                    <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Política de Juros</dt>
                    <dd class="mt-1 font-semibold text-slate-700" x-text="formCobranca.interest_policy === 'no_interest' ? 'Sem Juros' : (formCobranca.interest_policy === 'market' ? 'Mercado' : 'Personalizada')"></dd>
                </div>
                <div>
                    <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Tipo de Vencimento</dt>
                    <dd class="mt-1 font-semibold text-slate-700" x-text="formCobranca.due_type === 'immediate_charge' ? 'Imediato' : (formCobranca.due_type === 'due_day' ? 'Dia Fixo' : 'Imediato + Fixo')"></dd>
                </div>
                <div x-show="formCobranca.nfse_policy && formCobranca.nfse_policy !== 'no_nfse'">
                    <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">NFSe</dt>
                    <dd class="mt-1 font-semibold text-slate-700" x-text="formCobranca.nfse_policy === 'automatic' ? 'Automática' : 'Manual'"></dd>
                </div>
            </dl>
        </div>

        {{-- Cliente --}}
        <div class="space-y-4 rounded-2xl border border-slate-200/60 p-5" x-show="formCobranca.customer">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <h5 class="font-bold text-blue-950 uppercase tracking-tight text-xs">Dados do Cliente</h5>
            </div>
            <div class="flex items-start gap-4">
                <div class="h-10 w-10 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 font-bold text-sm" x-text="formCobranca.client_name ? formCobranca.client_name.substring(0,1).toUpperCase() : 'C'"></div>
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-slate-900" x-text="formCobranca.client_name || '—'"></p>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="formCobranca.email || '—'"></p>
                    <p class="text-[10px] text-slate-400 mt-1 font-mono" x-text="formCobranca.document ? 'CPF/CNPJ: ' + formCobranca.document : ''"></p>
                </div>
            </div>
        </div>

        {{-- Ações e Links --}}
        <div class="space-y-4">
            <div class="space-y-3 rounded-2xl border border-slate-200/60 p-5" x-show="offerClientBase && !formCobranca.is_remote">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <h5 class="font-bold text-blue-950 uppercase tracking-tight text-xs">Fatura na Integração</h5>
                    <span x-show="billingDetailsLoading" class="text-[10px] uppercase tracking-wide text-slate-400 font-semibold">Carregando...</span>
                </div>

                <p class="text-xs text-amber-700" x-show="billingDetailsError" x-text="billingDetailsError"></p>

                <dl class="grid grid-cols-1 gap-x-3 gap-y-3 md:grid-cols-2" x-show="billingDetails">
                    <div class="min-w-0">
                        <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">UUID</dt>
                        <dd class="mt-0.5 font-mono text-xs text-slate-700 break-all" x-text="billingDetails?.uuid || '—'"></dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Status</dt>
                        <dd class="mt-0.5 text-slate-800 font-semibold" x-text="billingDetails?.status || '—'"></dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Valor cobrado</dt>
                        <dd class="mt-0.5 text-slate-900 font-semibold" x-text="'R$ ' + Number(billingDetails?.amount_billed || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 })"></dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Valor pago</dt>
                        <dd class="mt-0.5 text-slate-900 font-semibold" x-text="'R$ ' + Number(billingDetails?.amount_paid || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2 })"></dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Vencimento</dt>
                        <dd class="mt-0.5 text-slate-700" x-text="formatBillingDate(billingDetails?.due_date)"></dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Data de pagamento</dt>
                        <dd class="mt-0.5 text-slate-700" x-text="formatBillingDate(billingDetails?.date_paid)"></dd>
                    </div>
                    <div class="min-w-0 md:col-span-2" x-show="billingDetails?.description">
                        <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Descrição</dt>
                        <dd class="mt-0.5 text-slate-700" x-text="billingDetails?.description"></dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Criada em</dt>
                        <dd class="mt-0.5 text-slate-700" x-text="formatBillingDateTime(billingDetails?.created_at)"></dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Atualizada em</dt>
                        <dd class="mt-0.5 text-slate-700" x-text="formatBillingDateTime(billingDetails?.updated_at)"></dd>
                    </div>
                </dl>
            </div>

            <div x-show="formCobranca.public_checkout_url || formCobranca.clientbase_checkout_url" class="space-y-2">
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Link de Checkout / Fatura</p>
                <div class="flex items-center gap-2">
                    <input type="text" readonly :value="formCobranca.public_checkout_url || formCobranca.clientbase_checkout_url" class="flex-1 rounded-xl border-slate-200 bg-slate-50 px-3 py-2 font-mono text-xs text-slate-600 focus:ring-0" />
                    <a :href="formCobranca.public_checkout_url || formCobranca.clientbase_checkout_url" target="_blank" class="btn-brand-glow rounded-xl p-2" title="Abrir link">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                </div>
            </div>
            
            <div x-show="formCobranca.custom_output_url" class="space-y-2">
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">URL de Redirecionamento</p>
                <div class="flex items-center gap-2">
                    <input type="text" readonly :value="formCobranca.custom_output_url" class="flex-1 rounded-xl border-slate-200 bg-slate-50 px-3 py-2 font-mono text-xs text-slate-400 focus:ring-0" />
                    <a :href="formCobranca.custom_output_url" target="_blank" class="rounded-xl border border-slate-200 p-2 text-slate-400 hover:bg-slate-50" title="Abrir link">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200/90 bg-slate-50/90 px-6 py-4">
        <button
            type="button"
            class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-amber-200 bg-amber-50 px-5 text-sm font-semibold text-amber-950 hover:bg-amber-100"
            x-show="offerClientBase && formCobranca.status === 'Pago' && formCobranca.clientbase_payment_uuid && !formCobranca.is_remote"
            @click="cobrancaModal = 'reverse'"
        >
            Estornar na integração
        </button>
        <button type="button" class="btn-outline-brand-glow min-h-[2.75rem] px-5 text-sm font-semibold" @click="cobrancaModal = null">Fechar</button>
    </div>
</x-modal-frame>
