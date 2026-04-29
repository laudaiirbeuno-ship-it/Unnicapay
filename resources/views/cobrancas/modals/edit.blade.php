<x-modal-frame open-when="cobrancaModal === 'edit'" close-with="cobrancaModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Editar cobrança</h4>
                <p class="text-xs text-slate-500">Campos alinhados ao endpoint de atualização de faturamento (PATCH /v3/billings/{uuid})</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="cobrancaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <form method="POST" class="max-h-[min(80vh,720px)] overflow-y-auto px-6 py-5" x-bind:action="'{{ url('/cobrancas') }}/' + (formCobranca.id || '')">
        @csrf
        @method('PUT')
        <div class="space-y-5">
            <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
                <span class="app-report-strip-icon h-9 w-9 shrink-0">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </span>
                <span class="text-sm font-semibold tracking-tight text-blue-950">Cliente(s) e valor da fatura</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Descrição/Título <span class="text-red-600">*</span></label>
                    <input name="title" type="text" x-model="formCobranca.title" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    <p class="mt-1 text-[11px] text-slate-500">Correspondência API: <span class="font-mono">description</span></p>
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Descrição na Fatura</label>
                    <input name="billing_description" type="text" x-model="formCobranca.billing_description" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Descrição Interna</label>
                    <textarea name="description" rows="2" x-model="formCobranca.description" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none"></textarea>
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Mensagem ao Cliente</label>
                    <textarea name="message" rows="2" x-model="formCobranca.message" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none"></textarea>
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Cliente (customer_uuid) <span class="text-red-600">*</span></label>
                    <select name="client_id" x-model="formCobranca.client_id" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        @foreach ($clientes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Valor cobrado (R$) <span class="text-red-600">*</span></label>
                    <input id="ch-edit-amount" name="amount" type="text" inputmode="decimal" placeholder="0,00" x-model="formCobranca.amount" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    <p class="mt-1 text-[11px] text-slate-500">Correspondência API: <span class="font-mono">amount_billed</span></p>
                </div>
                <div class="min-w-0">
                    <input type="hidden" name="charge_has_adhesion_fee" :value="formCobranca.charge_has_adhesion_fee ? 1 : 0" />
                    <label class="mb-1 block text-xs font-medium text-slate-600">Taxa de adesão (R$)</label>
                    <label class="mb-2 flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" class="rounded border-slate-300" :checked="formCobranca.charge_has_adhesion_fee" @change="formCobranca.charge_has_adhesion_fee = $event.target.checked" />
                        <span>Ativar taxa de adesão</span>
                    </label>
                    <input id="ch-edit-first-amount" name="first_amount" type="text" inputmode="decimal" placeholder="Opcional" x-model="formCobranca.first_amount" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Quantidade</label>
                    <input name="quantity" type="number" min="1" x-model="formCobranca.quantity" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Qtd. Padrão</label>
                    <input name="quantity_default" type="number" min="1" x-model="formCobranca.quantity_default" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Status <span class="text-red-600">*</span></label>
                    <select name="status" x-model="formCobranca.status" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="Pendente">Pendente</option>
                        <option value="Pago">Pago</option>
                        <option value="Vencido">Vencido</option>
                        <option value="active">Ativo</option>
                        <option value="pending">Pendente (API)</option>
                        <option value="expired">Expirado</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Categoria</label>
                    <input name="category" type="text" x-model="formCobranca.category" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Tags</label>
                    <input name="tags" type="text" x-model="formCobranca.tags" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Subdomínio</label>
                    <input name="subdomain" type="text" x-model="formCobranca.subdomain" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Cupom / Grupo</label>
                    <input name="cupom" type="text" x-model="formCobranca.cupom" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">URL de Redirecionamento</label>
                    <input name="custom_output_url" type="url" maxlength="2048" x-model="formCobranca.custom_output_url" placeholder="https://… (após pagamento)" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
            </div>
            <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="enable_customer_select_quantity" value="1" x-model="formCobranca.enable_customer_select_quantity" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                    <span>Permitir cliente alterar quantidade</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="prorated_charge" value="1" x-model="formCobranca.prorated_charge" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                    <span>Cobrança Proporcional (Prorata)</span>
                </label>
            </div>

            <div class="border-t border-slate-200/90 pt-5">
                <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
                    <span class="app-report-strip-icon h-9 w-9 shrink-0">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                    <span class="text-sm font-semibold tracking-tight text-blue-950">Datas, ciclos e meios de pagamento</span>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Emissão <span class="text-red-600">*</span></label>
                    <input name="issued_at" type="date" x-model="formCobranca.issued_at" @change="syncCreateChargeDueFromDelay()" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Data de vencimento <span class="text-red-600">*</span></label>
                    <input name="due_date" type="date" x-model="formCobranca.due_date" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    <p class="mt-1 text-[11px] text-slate-500">Correspondência API: <span class="font-mono">due_date / competence_date</span></p>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Data de pagamento</label>
                    <input name="paid_at" type="date" x-model="formCobranca.paid_at" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Meio de pagamento</label>
                    <select name="payment_method" x-model="formCobranca.payment_method" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        @forelse ($enabledChargeMethods as $method)
                            <option value="{{ $method }}">{{ $chargeMethodLabels[$method] ?? $method }}</option>
                        @empty
                            <option value="" disabled selected>Nenhum meio ativo</option>
                        @endforelse
                    </select>
                    <p class="mt-1 text-[11px] text-slate-500">Correspondência API: <span class="font-mono">payments[]</span></p>
                </div>
            </div>

            @include('cobrancas.partials.charge-terms-fields', ['mode' => 'edit', 'idPrefix' => 'ed-ct'])

            <div class="border-t border-slate-200/90 pt-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Tipo de cobrança</label>
                    <select name="charge_kind" x-model="formCobranca.charge_kind" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        @forelse ($enabledChargeTypes as $chargeType)
                            <option value="{{ $chargeType }}">{{ $chargeTypeLabels[$chargeType] ?? $chargeType }}</option>
                        @empty
                            <option value="" disabled selected>Nenhum tipo ativo</option>
                        @endforelse
                    </select>
                    <p class="mt-1 text-[11px] text-slate-500">Correspondência API: <span class="font-mono">total_cycles</span></p>
                </div>
                <div class="min-w-0" x-show="formCobranca.charge_kind === 'recorrente'" x-cloak>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Frequência</label>
                    <select name="recurrence_frequency" x-model="formCobranca.recurrence_frequency" x-bind:disabled="formCobranca.charge_kind !== 'recorrente'" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none disabled:bg-slate-50 disabled:text-slate-400">
                        <option value="monthly">Mensal</option>
                        <option value="quarterly">Trimestral</option>
                        <option value="yearly">Anual</option>
                    </select>
                </div>
                <div class="min-w-0" x-show="formCobranca.charge_kind === 'recorrente' || formCobranca.charge_kind === 'parcelamento' || formCobranca.charge_kind === 'carne'" x-cloak>
                    <label class="mb-1 block text-xs font-medium text-slate-600" x-text="formCobranca.charge_kind === 'recorrente' ? 'Ciclos totais (total_cycles)' : 'N.º de parcelas / ciclos'"></label>
                    <input name="recurrence_total_cycles" type="number" min="1" max="240" x-model="formCobranca.recurrence_total_cycles" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <input type="hidden" name="recurrence_frequency" value="monthly" x-bind:disabled="formCobranca.charge_kind !== 'parcelamento' && formCobranca.charge_kind !== 'carne'" />
                <div class="min-w-0 sm:col-span-2" x-show="['recorrente', 'parcelamento', 'carne', 'crediario'].includes(formCobranca.charge_kind)" x-cloak>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Primeira mensalidade / vencimento</label>
                    <select name="first_payment_delay_mode" x-model="formCobranca.first_payment_delay_mode" @change="syncCreateChargeDueFromDelay()" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_NONE }}">Manual (campo data de vencimento)</option>
                        <option value="{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_30_DAYS }}">30 dias após a emissão</option>
                        <option value="{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_CUSTOM }}">Personalizar data da primeira mensalidade</option>
                    </select>
                </div>
                <div class="min-w-0 sm:col-span-2" x-show="['recorrente', 'parcelamento', 'carne', 'crediario'].includes(formCobranca.charge_kind) && formCobranca.first_payment_delay_mode === '{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_CUSTOM }}'" x-cloak>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Data da primeira mensalidade</label>
                    <input name="first_payment_custom_date" type="date" x-model="formCobranca.first_payment_custom_date" @change="syncCreateChargeDueFromDelay()" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
            </div>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
            <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="cobrancaModal = null">Cancelar</button>
            <button type="submit" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold">Salvar alterações</button>
        </div>
    </form>
</x-modal-frame>
