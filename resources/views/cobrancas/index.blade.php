@php
    $clientBaseInvoiceBase = rtrim((string) config('services.clientbase.billings_public_base_url', 'https://fatura.clientbase.com.br'), '/').'/';
    $produtosCatalogForJs = ($produtosCatalog ?? collect())->map(fn ($p) => [
        'id' => (int) $p->id,
        'nome' => (string) $p->nome,
        'tipo' => (string) $p->tipo,
        'valor' => (float) $p->valor,
        'has_adhesion_fee' => (bool) ($p->has_adhesion_fee ?? false),
        'adhesion_fee' => $p->adhesion_fee !== null ? (float) $p->adhesion_fee : null,
        'first_payment_delay_mode' => (string) ($p->first_payment_delay_mode ?? \App\Models\Produto::FIRST_PAYMENT_DELAY_NONE),
        'first_payment_custom_date' => $p->first_payment_custom_date?->format('Y-m-d') ?? '',
        'redirect_after_payment_url' => (string) ($p->redirect_after_payment_url ?? ''),
    ])->values();
@endphp

<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            offerClientBase: @json($offerClientBase),
            produtosCatalog: @json($produtosCatalogForJs),
            selectedProdutoId: '',
            titleLockedFromPlano: false,
            clientBaseInvoiceBase: @js($clientBaseInvoiceBase),
            checkoutBase: @js(url('/checkout')),
            cobrancaModal: null,
            openRowId: null,
            actionCobranca: null,
            menuTop: 0,
            menuLeft: 0,
            search: '',
            statusFilter: '',
            billingDetailsLoading: false,
            billingDetailsError: '',
            billingDetails: null,
            installmentSimulatorLoading: false,
            installmentSimulatorError: '',
            installmentSimulatorResult: null,
            installmentSimulator: {
                amount: '',
                max_installments: '12',
                max_installments_without_fee: '',
                by_installment_module: true,
                payment_types: ['credit_card', 'credit_card_recurring', 'credit_card_installments'],
            },
            formCobranca: {
                id: null,
                client_id: '',
                amount: '',
                status: 'Pendente',
                category: '',
                issued_at: '',
                due_date: '',
                paid_at: '',
                payment_method: 'PIX',
                charge_kind: 'unica',
                recurrence_frequency: 'monthly',
                recurrence_total_cycles: '12',
                clientbase_checkout_url: '',
                public_checkout_url: '',
                clientbase_payment_uuid: '',
                is_delinquent: false,
                is_remote: false,
                fine_percent: '',
                interest_percent_month: '',
                on_time_discount_percent: '',
                serasa_negativation_enabled: false,
                serasa_negativation_after_days: '15',
                uuid: '',
                title: '',
                description: '',
                open_count: 0,
                charge_type: '',
                payment_type: '',
                interest_policy: 'no_interest',
                discount_policy: 'no_discount',
                created_at: '',
                email: '',
                document: '',
                customer: false,
                first_amount: '',
                charge_has_adhesion_fee: false,
                first_payment_delay_mode: '{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_NONE }}',
                first_payment_custom_date: '',
                send_customer_welcome: false,
                billing_description: '',
                message: '',
                custom_output_url: '',
                quantity: 1,
                enable_customer_select_quantity: false,
                quantity_default: 1,
                tags: '',
                subdomain: '',
                cupom: '',
                bonus_policy: 'no_bonus',
                nfse_policy: 'no_nfse',
                limit_days_for_payment: '',
                due_day: '',
                due_type: 'immediate_charge',
                prorated_charge: false
            },
            filterCobranca(statusLabel, nome, id, valorBusca, formaPg) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                const matchSearch =
                    !q ||
                    (nome || '').toLowerCase().includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q) ||
                    (valorBusca || '').toLowerCase().includes(q) ||
                    (formaPg || '').toLowerCase().includes(q);
                const matchStatus = !this.statusFilter || statusLabel === this.statusFilter;
                return matchSearch && matchStatus;
            },
            normalizeCobranca(c) {
                if (!c) {
                    return { id: null, client_id: '', client_name: '', amount: '', status: 'Pendente', category: '', issued_at: '', due_date: '', paid_at: '', payment_method: 'PIX', charge_kind: 'unica', recurrence_frequency: 'monthly', recurrence_total_cycles: '12', clientbase_checkout_url: '', public_checkout_url: '', public_token: '', clientbase_payment_uuid: '', is_delinquent: false, is_remote: false, fine_percent: '', interest_percent_month: '', on_time_discount_percent: '', serasa_negativation_enabled: false, serasa_negativation_after_days: '15', uuid: '', title: '', description: '', open_count: 0, charge_type: '', payment_type: '', interest_policy: 'no_interest', discount_policy: 'no_discount', created_at: '', email: '', document: '', customer: false, first_amount: '', charge_has_adhesion_fee: false, first_payment_delay_mode: '{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_NONE }}', first_payment_custom_date: '', send_customer_welcome: false, billing_description: '', message: '', custom_output_url: '', quantity: 1, enable_customer_select_quantity: false, quantity_default: 1, tags: '', subdomain: '', cupom: '', bonus_policy: 'no_bonus', nfse_policy: 'no_nfse', limit_days_for_payment: '', due_day: '', due_type: 'immediate_charge', prorated_charge: false };
                }
                return {
                    id: c.id,
                    client_id: String(c.client_id),
                    client_name: c.client_name || '',
                    amount: String(c.amount),
                    status: c.status,
                    category: c.category || '',
                    issued_at: c.issued_at,
                    due_date: c.due_date,
                    paid_at: c.paid_at || '',
                    payment_method: c.payment_method || 'PIX',
                    charge_kind: c.charge_kind || 'unica',
                    recurrence_frequency: c.recurrence_frequency || 'monthly',
                    recurrence_total_cycles: c.recurrence_total_cycles != null ? String(c.recurrence_total_cycles) : '12',
                    clientbase_checkout_url: c.clientbase_checkout_url || '',
                    public_checkout_url: c.public_checkout_url || '',
                    public_token: c.public_token || '',
                    clientbase_payment_uuid: c.clientbase_payment_uuid || '',
                    is_delinquent: !!c.is_delinquent,
                    is_remote: !!(c.is_remote ?? c.fromApi),
                    fine_percent: c.fine_percent != null && c.fine_percent !== '' ? String(c.fine_percent) : '',
                    interest_percent_month: c.interest_percent_month != null && c.interest_percent_month !== '' ? String(c.interest_percent_month) : '',
                    on_time_discount_percent: c.on_time_discount_percent != null && c.on_time_discount_percent !== '' ? String(c.on_time_discount_percent) : '',
                    serasa_negativation_enabled: !!(c.serasa_negativation_enabled),
                    serasa_negativation_after_days: c.serasa_negativation_after_days != null ? String(c.serasa_negativation_after_days) : '15',
                    uuid: c.uuid || '',
                    title: c.title || '',
                    description: c.description || '',
                    open_count: c.open_count || 0,
                    charge_type: c.charge_type || '',
                    payment_type: c.payment_type || '',
                    interest_policy: c.interest_policy || 'no_interest',
                    discount_policy: c.discount_policy || 'no_discount',
                    created_at: c.created_at || '',
                    email: c.email || '',
                    document: c.document || '',
                    customer: !!c.customer,
                    first_amount: c.first_amount != null && c.first_amount !== '' ? String(c.first_amount) : '',
                    charge_has_adhesion_fee: !!(c.charge_has_adhesion_fee ?? (c.first_amount != null && Number(c.first_amount) > 0)),
                    first_payment_delay_mode: c.first_payment_delay_mode || '{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_NONE }}',
                    first_payment_custom_date: c.first_payment_custom_date || '',
                    send_customer_welcome: !!(c.send_customer_welcome),
                    billing_description: c.billing_description || '',
                    message: c.message || '',
                    custom_output_url: c.custom_output_url || '',
                    quantity: c.quantity || 1,
                    enable_customer_select_quantity: !!c.enable_customer_select_quantity,
                    quantity_default: c.quantity_default || 1,
                    tags: c.tags || '',
                    subdomain: c.subdomain || '',
                    cupom: c.cupom || '',
                    bonus_policy: c.bonus_policy || 'no_bonus',
                    nfse_policy: c.nfse_policy || 'no_nfse',
                    limit_days_for_payment: c.limit_days_for_payment || '',
                    due_day: c.due_day || '',
                    due_type: c.due_type || 'immediate_charge',
                    prorated_charge: !!c.prorated_charge
                };
            },
            formatBillingDate(value) {
                if (!value) return '—';
                const d = new Date(value);
                if (Number.isNaN(d.getTime())) return String(value);
                return d.toLocaleDateString('pt-BR');
            },
            formatBillingDateTime(value) {
                if (!value) return '—';
                const d = new Date(value);
                if (Number.isNaN(d.getTime())) return String(value);
                return d.toLocaleString('pt-BR');
            },
            async fetchBillingDetails(c) {
                this.billingDetails = null;
                this.billingDetailsError = '';
                this.billingDetailsLoading = false;

                if (!this.offerClientBase || !c || !c.id || c.is_remote || c.fromApi) {
                    return;
                }

                this.billingDetailsLoading = true;
                try {
                    const response = await fetch(`{{ url('/cobrancas') }}/${encodeURIComponent(c.id)}/detalhes-fatura`, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                        },
                    });
                    const json = await response.json();
                    if (!response.ok || json?.error) {
                        this.billingDetailsError = json?.message || 'Não foi possível carregar os detalhes da fatura.';
                        return;
                    }
                    this.billingDetails = json?.record || null;
                } catch (error) {
                    this.billingDetailsError = error?.message || 'Falha de rede ao consultar a fatura.';
                } finally {
                    this.billingDetailsLoading = false;
                }
            },
            toggleRowActions(id, $event, ch) {
                if (this.openRowId === id) {
                    this.openRowId = null;
                    this.actionCobranca = null;
                    return;
                }
                this.openRowId = id;
                this.actionCobranca = ch;
                const el = $event.currentTarget;
                const r = el.getBoundingClientRect();
                const w = 208;
                this.menuTop = r.bottom + 4;
                this.menuLeft = Math.min(window.innerWidth - w - 8, Math.max(8, r.right - w));
            },
            resolveBillingUrl(c) {
                if (!c) return '';
                // Exigir URL de fatura já definida, sem fallback automático.
                const publicUrl = String(c.public_checkout_url || '').trim();
                const methodRaw = String(c.payment_method || '').trim();
                const normalizedMethod = methodRaw.toLowerCase();
                const shouldLockMethod = normalizedMethod !== 'cliente escolhe' && normalizedMethod !== 'cliente_escolhe';
                const preferredMethod = shouldLockMethod ? encodeURIComponent(methodRaw) : '';
                if (publicUrl !== '') {
                    return preferredMethod ? `${publicUrl}${publicUrl.includes('?') ? '&' : '?'}pm=${preferredMethod}` : publicUrl;
                }
                return '';
            },
            openBillingLink(c) {
                const url = this.resolveBillingUrl(c);
                if (!url) {
                    alert('Esta cobrança ainda não possui link de fatura disponível.');
                    return;
                }
                window.open(url, '_blank', 'noopener');
            },
            openCreate() {
                this.formCobranca = this.normalizeCobranca(null);
                const today = new Date().toISOString().slice(0, 10);
                this.formCobranca.issued_at = today;
                this.formCobranca.due_date = today;
                this.formCobranca.charge_has_adhesion_fee = false;
                this.formCobranca.first_amount = '';
                this.formCobranca.first_payment_delay_mode = '{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_NONE }}';
                this.formCobranca.first_payment_custom_date = '';
                this.formCobranca.custom_output_url = '';
                this.selectedProdutoId = '';
                this.titleLockedFromPlano = false;
                this.resetInstallmentSimulator();
                this.installmentSimulator.amount = '';
                this.cobrancaModal = 'create';
                this.openRowId = null;
                setTimeout(() => window.initMoneyMasks?.(), 50);
            },
            syncCreateChargeDueFromDelay() {
                const kind = String(this.formCobranca.charge_kind || '');
                if (!['recorrente', 'parcelamento', 'carne', 'crediario'].includes(kind)) {
                    return;
                }
                const issued = String(this.formCobranca.issued_at || '').trim();
                const mode = String(this.formCobranca.first_payment_delay_mode || '');
                if (mode === '{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_30_DAYS }}' && issued) {
                    const d = new Date(issued + 'T12:00:00');
                    if (!Number.isNaN(d.getTime())) {
                        d.setDate(d.getDate() + 30);
                        this.formCobranca.due_date = d.toISOString().slice(0, 10);
                    }
                } else if (mode === '{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_CUSTOM }}' && String(this.formCobranca.first_payment_custom_date || '').trim() !== '') {
                    this.formCobranca.due_date = String(this.formCobranca.first_payment_custom_date).trim();
                }
            },
            findProdutoById(id) {
                const pid = Number.parseInt(String(id || ''), 10);
                if (!Number.isFinite(pid)) return null;
                return (this.produtosCatalog || []).find((p) => Number(p.id) === pid) || null;
            },
            suggestCyclesByProdutoTipo(tipo) {
                const map = { semanal: 4, mensal: 12, anual: 12 };
                return map[String(tipo || '').toLowerCase()] || 12;
            },
            applySelectedProduto() {
                const produto = this.findProdutoById(this.selectedProdutoId);
                if (!produto) {
                    this.titleLockedFromPlano = false;
                    return;
                }
                this.formCobranca.title = String(produto.nome || '');
                if (String(this.formCobranca.billing_description || '').trim() === '') {
                    this.formCobranca.billing_description = String(produto.nome || '');
                }
                this.titleLockedFromPlano = true;
                if (Number(this.formCobranca.amount || 0) <= 0 || String(this.formCobranca.amount || '').trim() === '') {
                    this.formCobranca.amount = Number(produto.valor || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
                if (this.formCobranca.charge_kind === 'recorrente') {
                    this.formCobranca.recurrence_total_cycles = String(this.suggestCyclesByProdutoTipo(produto.tipo));
                }
                if (produto.has_adhesion_fee && produto.adhesion_fee != null && Number(produto.adhesion_fee) > 0) {
                    this.formCobranca.charge_has_adhesion_fee = true;
                    this.formCobranca.first_amount = Number(produto.adhesion_fee).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                } else {
                    this.formCobranca.charge_has_adhesion_fee = false;
                    this.formCobranca.first_amount = '';
                }
                this.formCobranca.first_payment_delay_mode = produto.first_payment_delay_mode || '{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_NONE }}';
                this.formCobranca.first_payment_custom_date = produto.first_payment_custom_date || '';
                this.formCobranca.custom_output_url = produto.redirect_after_payment_url || '';
                this.syncCreateChargeDueFromDelay();
            },
            unlockCreateTitle() {
                this.titleLockedFromPlano = false;
            },
            onChargeKindChanged(kind) {
                this.formCobranca.charge_kind = kind;
                if (!['recorrente', 'parcelamento', 'carne', 'crediario'].includes(kind)) {
                    this.selectedProdutoId = '';
                    this.titleLockedFromPlano = false;
                    this.formCobranca.first_payment_delay_mode = '{{ \App\Models\Charge::FIRST_PAYMENT_DELAY_NONE }}';
                    this.formCobranca.first_payment_custom_date = '';
                }
                if (kind === 'recorrente' && (!this.formCobranca.recurrence_total_cycles || Number(this.formCobranca.recurrence_total_cycles) < 1)) {
                    this.formCobranca.recurrence_total_cycles = '12';
                }
                this.syncCreateChargeDueFromDelay();
            },
            resetInstallmentSimulator() {
                this.installmentSimulatorLoading = false;
                this.installmentSimulatorError = '';
                this.installmentSimulatorResult = null;
                this.installmentSimulator.max_installments = '12';
                this.installmentSimulator.max_installments_without_fee = '';
                this.installmentSimulator.by_installment_module = true;
                this.installmentSimulator.payment_types = ['credit_card', 'credit_card_recurring', 'credit_card_installments'];
            },
            openInstallmentSimulator() {
                this.resetInstallmentSimulator();
                this.openRowId = null;
                this.cobrancaModal = 'installment-simulator';
            },
            parsePtBrMoney(value) {
                const raw = String(value ?? '').trim();
                if (!raw) return null;
                const normalized = raw.replace(/\./g, '').replace(',', '.');
                const amount = Number.parseFloat(normalized);
                return Number.isFinite(amount) ? amount : null;
            },
            formatSimulatorMoney(value) {
                const number = Number(value ?? 0);
                if (!Number.isFinite(number)) {
                    return 'R$ 0,00';
                }
                return number.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
            },
            formatInstallmentPaymentType(type) {
                const value = String(type || '').trim();
                const labels = {
                    credit_card: 'Cartao de credito',
                    credit_card_recurring: 'Cartao de credito recorrente',
                    credit_card_installments: 'Cartao de credito parcelado',
                };
                return labels[value] || value || 'Opcao de pagamento';
            },
            async runInstallmentSimulator() {
                this.installmentSimulatorError = '';
                this.installmentSimulatorResult = null;

                const amount = this.parsePtBrMoney(this.installmentSimulator.amount);
                const maxInstallments = Number.parseInt(this.installmentSimulator.max_installments || '0', 10);
                const maxWithoutFeeRaw = String(this.installmentSimulator.max_installments_without_fee || '').trim();
                const maxWithoutFee = maxWithoutFeeRaw === '' ? null : Number.parseInt(maxWithoutFeeRaw, 10);

                if (amount === null || amount <= 0) {
                    this.installmentSimulatorError = 'Informe um valor válido para simular.';
                    return;
                }
                if (!Number.isInteger(maxInstallments) || maxInstallments < 1 || maxInstallments > 12) {
                    this.installmentSimulatorError = 'Máximo de parcelas deve estar entre 1 e 12.';
                    return;
                }
                if (maxWithoutFee !== null && (!Number.isInteger(maxWithoutFee) || maxWithoutFee < 1 || maxWithoutFee > maxInstallments)) {
                    this.installmentSimulatorError = 'Parcelas sem juros deve ser menor ou igual ao máximo de parcelas.';
                    return;
                }

                const params = new URLSearchParams();
                params.append('amount', String(amount));
                params.append('max_installments', String(maxInstallments));
                if (maxWithoutFee !== null) {
                    params.append('max_installments_without_fee', String(maxWithoutFee));
                }
                params.append('by_installment_module', this.installmentSimulator.by_installment_module ? '1' : '0');
                if (this.installmentSimulator.by_installment_module) {
                    (this.installmentSimulator.payment_types || []).forEach((type) => params.append('payment_types[]', type));
                }

                this.installmentSimulatorLoading = true;
                try {
                    const response = await fetch(`{{ route('cobrancas.simulador-parcelamento') }}?${params.toString()}`, {
                        method: 'GET',
                        headers: { 'Accept': 'application/json' },
                    });
                    const json = await response.json();
                    if (!response.ok || json?.error) {
                        this.installmentSimulatorError = json?.message || 'Falha ao simular parcelamento.';
                        return;
                    }
                    this.installmentSimulatorResult = json;
                } catch (error) {
                    this.installmentSimulatorError = error?.message || 'Falha de rede ao consultar simulador.';
                } finally {
                    this.installmentSimulatorLoading = false;
                }
            },
            async openShow(c) {
                this.formCobranca = this.normalizeCobranca(c);
                this.cobrancaModal = 'show';
                this.openRowId = null;
                await this.fetchBillingDetails(c);
            },
            openEdit(c) {
                if (c && (c.is_remote || c.fromApi)) {
                    return;
                }
                if (c && c.is_delinquent) {
                    return;
                }
                this.formCobranca = this.normalizeCobranca(c);
                this.cobrancaModal = 'edit';
                this.openRowId = null;
                setTimeout(() => window.initMoneyMasks?.(), 50);
            },
            openDelete(c) {
                if (c && (c.is_remote || c.fromApi)) {
                    return;
                }
                if (c && c.is_delinquent) {
                    return;
                }
                this.formCobranca = this.normalizeCobranca(c);
                this.cobrancaModal = 'delete';
                this.openRowId = null;
            },
            openReverse(c) {
                this.formCobranca = this.normalizeCobranca(c);
                this.cobrancaModal = 'reverse';
                this.openRowId = null;
            },
            openMarkPaid(c) {
                if (c && (c.is_remote || c.fromApi)) {
                    return;
                }
                this.formCobranca = this.normalizeCobranca(c);
                this.cobrancaModal = 'mark-paid';
                this.openRowId = null;
            },
            openChargeCard(c) {
                if (c && (c.is_remote || c.fromApi)) {
                    return;
                }
                this.formCobranca = this.normalizeCobranca(c);
                this.cobrancaModal = 'charge-card';
                this.openRowId = null;
            },
        }"
        @keydown.escape.window="cobrancaModal = null; openRowId = null"
    >
        <x-ui.page>
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if (session('warning'))
                <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="alert">
                    {{ session('warning') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                    <p class="font-medium">Corrija os campos abaixo e tente novamente.</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-ui.metrics-grid>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V9"/></svg>
                        </span>
                        <p class="text-sm font-medium">Total de cobranças</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($totalCobrancas, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Volume total de registros no sistema</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Cobranças pagas</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($cobrancasPagas, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs app-text-brand">{{ $pctPagasSobreTotal }}% do total · liquidadas no período</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Cobranças pendentes</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($cobrancasPendentes, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $pctPendentesSobreTotal }}% do total · aguardando pagamento</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Cobranças vencidas</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($cobrancasVencidas, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $pctVencidasSobreTotal }}% do total · vencimento ultrapassado</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.table-panel scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Lista de cobranças</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input
                                type="search"
                                x-model="search"
                                placeholder="Buscar por cliente, ID, valor ou forma de pagamento…"
                                class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 app-input-focus focus:outline-none"
                            />
                        </div>
                        <select
                            x-model="statusFilter"
                            class="min-h-[2.5rem] w-full min-w-0 flex-1 rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-8 text-sm text-slate-800 app-input-focus focus:outline-none sm:min-w-[12rem] sm:flex-1"
                        >
                            <option value="">Todos os status</option>
                            <option value="Pago">Pago</option>
                            <option value="Pendente">Pendente</option>
                            <option value="Vencido">Vencido</option>
                        </select>
                        <button
                            type="button"
                            class="btn-brand-glow inline-flex min-h-[3rem] shrink-0 items-center justify-center gap-2 rounded-xl px-6 text-base font-semibold sm:min-w-[11rem]"
                            @click="openCreate()"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Nova cobrança
                        </button>
                        <button
                            type="button"
                            class="inline-flex min-h-[3rem] shrink-0 items-center justify-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-4 text-sm font-semibold text-blue-900 hover:bg-blue-100"
                            x-show="offerClientBase"
                            @click="openInstallmentSimulator()"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m-7 4h8m-9 4h10M5 4h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/></svg>
                            Simulador de parcelamento
                        </button>
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-blue-100">
                    <thead class="bg-blue-50/90">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID / Título</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Cliente</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Telefone</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor / Tipo</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Forma</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Vencimento</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Pagamento</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Acessos</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white text-sm whitespace-nowrap">
                        @forelse ($cobrancas as $ch)
                            @php
                                $valorFmt = number_format((float) $ch->amount, 2, ',', '.');
                                $valorBusca = 'r$ ' . $valorFmt;
                                $forma = $ch->payment_method ?: '';
                                $rowKey = 'r' . md5((string) $ch->id);
                                $idSearch = (string) ($ch->display_code ?? $ch->id);
                                $payloadCobranca = [
                                    'id' => $ch->id,
                                    'client_id' => $ch->client_id,
                                    'client_name' => $ch->client->name ?? '',
                                    'phone' => $ch->client->phone ?? '',
                                    'amount' => (string) $ch->amount,
                                    'status' => $ch->status,
                                    'category' => $ch->category ?? '',
                                    'title' => $ch->title ?? '',
                                    'description' => $ch->description ?? '',
                                    'issued_at' => $ch->issued_at->format('Y-m-d'),
                                    'due_date' => $ch->due_date->format('Y-m-d'),
                                    'paid_at' => $ch->paid_at ? $ch->paid_at->format('Y-m-d') : '',
                                    'payment_method' => $ch->payment_method ?? 'PIX',
                                    'charge_kind' => $ch->charge_kind ?? 'unica',
                                    'recurrence_frequency' => $ch->recurrence_frequency,
                                    'recurrence_total_cycles' => $ch->recurrence_total_cycles,
                                    'clientbase_product_link_uuid' => $ch->clientbase_product_link_uuid ?? '',
                                    'clientbase_checkout_url' => $ch->clientbase_checkout_url,
                                    'public_checkout_url' => $ch->public_checkout_url
                                        ?: (($ch->public_token ?? null) ? route('checkout.show', ['publicToken' => $ch->public_token]) : ''),
                                    'public_token' => $ch->public_token ?? '',
                                    'clientbase_payment_uuid' => $ch->clientbase_payment_uuid ?? '',
                                    'is_delinquent' => $ch->countsAsDelinquent(),
                                    'is_remote' => (bool) ($ch->is_remote ?? false),
                                    'fine_percent' => $ch->fine_percent !== null && $ch->fine_percent !== '' ? (string) $ch->fine_percent : '',
                                    'interest_percent_month' => $ch->interest_percent_month !== null && $ch->interest_percent_month !== '' ? (string) $ch->interest_percent_month : '',
                                    'on_time_discount_percent' => $ch->on_time_discount_percent !== null && $ch->on_time_discount_percent !== '' ? (string) $ch->on_time_discount_percent : '',
                                    'serasa_negativation_enabled' => (bool) ($ch->serasa_negativation_enabled ?? false),
                                    'serasa_negativation_after_days' => (string) ((int) ($ch->serasa_negativation_after_days ?? 15)),
                                    'open_count' => (int) ($ch->open_count ?? 0),
                                    'charge_type' => $ch->charge_type ?? '',
                                    'payment_type' => $ch->payment_type ?? '',
                                    'interest_policy' => $ch->interest_policy ?? '',
                                    'discount_policy' => $ch->discount_policy ?? '',
                                    'first_amount' => (string) ($ch->first_amount ?? ''),
                                    'send_customer_welcome' => (bool) ($ch->send_customer_welcome ?? false),
                                ];
                            @endphp
                            <tr
                                class="transition hover:bg-blue-50/50"
                                x-show="filterCobranca(@js($ch->status), @js($ch->client->name ?? ''), @js($idSearch), @js($valorBusca), @js($forma))"
                            >
                                <td class="px-4 py-3">
                                    <div class="flex flex-col">
                                        <span class="font-medium text-slate-800">#{{ $ch->display_code ?? str_pad((string) $ch->id, 4, '0', STR_PAD_LEFT) }}</span>
                                        <span class="text-[10px] text-slate-400 font-medium uppercase truncate max-w-[120px]" title="{{ $ch->title }}">{{ $ch->title ?: 'Sem título' }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $ch->client->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $ch->client->phone ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-col">
                                        <span class="font-bold text-slate-900">R$ {{ $valorFmt }}</span>
                                        <span class="text-[10px] text-slate-400 uppercase font-semibold">{{ $ch->charge_kind === 'recorrente' ? 'Recorrente' : ($ch->charge_kind === 'parcelamento' ? 'Parcelado' : 'Única') }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $ch->payment_method ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($ch->status === \App\Models\Charge::STATUS_PAGO || $ch->status === 'active')
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800">{{ $ch->status === 'active' ? 'Ativo' : 'Pago' }}</span>
                                    @elseif ($ch->status === \App\Models\Charge::STATUS_PENDENTE || $ch->status === 'pending')
                                        <span class="app-brand-badge">Pendente</span>
                                    @else
                                        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-800">{{ $ch->status === 'expired' ? 'Expirado' : 'Vencido' }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $ch->due_date->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $ch->paid_at ? $ch->paid_at->format('d/m/Y') : '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1.5 text-slate-600">
                                        <svg class="h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span class="text-xs font-medium">{{ (int) ($ch->open_count ?? 0) }}</span>
                                    </div>
                                </td>
                                <td class="relative px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition app-icon-action-btn"
                                        @click.stop="toggleRowActions(@js($rowKey), $event, @js($payloadCobranca))"
                                        aria-label="Ações da cobrança"
                                        :aria-expanded="openRowId === @js($rowKey)"
                                    >
                                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </button>
                                    <div
                                        x-show="openRowId === @js($rowKey)"
                                        x-cloak
                                        x-transition
                                        class="app-actions-menu absolute right-4 top-12 z-50 w-52 min-w-[13rem] rounded-xl border border-blue-200/90 bg-white p-1 text-left shadow-xl shadow-slate-900/10 ring-1 ring-blue-100/80"
                                        @click.outside="openRowId = null; actionCobranca = null"
                                    >
                                        <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openBillingLink(actionCobranca); openRowId = null">
                                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Ver fatura</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row"
                                            x-show="actionCobranca && !actionCobranca.is_remote && actionCobranca.status !== 'Pago' && actionCobranca.status !== 'active'"
                                            @click="openMarkPaid(actionCobranca); openRowId = null"
                                        >
                                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-emerald-700" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            <span>Marcar como paga</span>
                                        </button>
                                        <form :action="actionCobranca ? `{{ url('/cobrancas') }}/${actionCobranca.id}/reenviar` : '#'" method="post" class="contents" x-show="actionCobranca && !actionCobranca.is_remote">
                                            @csrf
                                            <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openRowId = null">
                                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                                <span>Reenviar cobrança</span>
                                            </button>
                                        </form>
                                        <button
                                            type="button"
                                            class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row"
                                            x-show="offerClientBase && actionCobranca && !actionCobranca.is_remote && actionCobranca.status === 'Pago' && actionCobranca.clientbase_payment_uuid"
                                            @click="openReverse(actionCobranca); openRowId = null"
                                        >
                                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-amber-700" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                                            <span>Estornar pagamento</span>
                                        </button>
                                        <form :action="actionCobranca ? `{{ url('/cobrancas') }}/${actionCobranca.id}/cancelar-pagamento-direto-clientbase` : '#'" method="post" class="contents" x-show="offerClientBase && actionCobranca && !actionCobranca.is_remote && actionCobranca.clientbase_payment_uuid">
                                            @csrf
                                            <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-amber-50 hover:text-amber-800" @click="openRowId = null">
                                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-amber-700" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                <span>Cancelar pagamento direto</span>
                                            </button>
                                        </form>
                                        <form :action="actionCobranca ? `{{ url('/cobrancas') }}/${actionCobranca.id}/antecipar` : '#'" method="post" class="contents" x-show="actionCobranca && !actionCobranca.is_remote && actionCobranca.status === 'Pendente'">
                                            @csrf
                                            <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openRowId = null">
                                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-blue-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3v-7"/></svg>
                                                <span>Antecipar cobrança</span>
                                            </button>
                                        </form>
                                        <form :action="actionCobranca ? `{{ url('/cobrancas') }}/${actionCobranca.id}/cancelar` : '#'" method="post" class="contents" x-show="actionCobranca && !actionCobranca.is_remote && actionCobranca.status !== 'Pago' && !actionCobranca.is_delinquent">
                                            @csrf
                                            <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-orange-50 hover:text-orange-700" @click="openRowId = null">
                                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-orange-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span>Cancelar cobrança</span>
                                            </button>
                                        </form>
                                        <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-red-50 hover:text-red-700" x-show="actionCobranca && !actionCobranca.is_remote && actionCobranca.status === 'Cancelada'" @click="openDelete(actionCobranca); openRowId = null">
                                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-red-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Excluir cobrança</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-8 text-center text-sm text-slate-500">Nenhuma cobrança registrada.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($cobrancas->hasPages())
                    <x-slot name="footer">
                        {{ $cobrancas->links() }}
                    </x-slot>
                @endif
            </x-ui.table-panel>

            @include('cobrancas.modals.create')
            @include('cobrancas.modals.edit')
            @include('cobrancas.modals.show')
            @include('cobrancas.modals.reverse')
            @include('cobrancas.modals.mark-paid')
            @include('cobrancas.modals.charge-card')
            @include('cobrancas.modals.delete')
            @include('cobrancas.modals.installment-simulator')
        </x-ui.page>
    </div>
</x-app-layout>
