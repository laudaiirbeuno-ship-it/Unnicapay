<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            servicoModal: null,
            openRowId: null,
            actionServico: null,
            menuTop: 0,
            menuLeft: 0,
            search: '',
            statusFilter: '',
            formServico: {
                id: null,
                nome: '',
                description: '',
                sku: '',
                duracao_estimada_minutos: '',
                duracao_label: '',
                valor: '',
                status: 'ativo',
                clientbase_product_uuid: '',
                created_at: '',
                has_adhesion_fee: false,
                adhesion_fee: '',
                first_payment_delay_mode: '{{ \App\Models\Servico::FIRST_PAYMENT_DELAY_NONE }}',
                first_payment_custom_date: '',
                first_payment_delay_label: '',
                redirect_after_payment_url: '',
            },
            filterServico(statusLabel, nome, id, valorBusca, desc, sku, cbUuid, durLabel) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                const hay = [nome, desc, sku, cbUuid, valorBusca, durLabel].map((s) => (s || '').toLowerCase()).join(' ');
                const matchSearch =
                    !q ||
                    hay.includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q);
                const matchStatus = !this.statusFilter || statusLabel === this.statusFilter;
                return matchSearch && matchStatus;
            },
            normalizeServico(s) {
                if (!s) {
                    return { id: null, nome: '', description: '', sku: '', duracao_estimada_minutos: '', duracao_label: '', valor: '', status: 'ativo', clientbase_product_uuid: '', created_at: '', has_adhesion_fee: false, adhesion_fee: '', first_payment_delay_mode: '{{ \App\Models\Servico::FIRST_PAYMENT_DELAY_NONE }}', first_payment_custom_date: '', first_payment_delay_label: '', redirect_after_payment_url: '' };
                }
                return {
                    id: s.id,
                    nome: s.nome || '',
                    description: s.description || '',
                    sku: s.sku || '',
                    duracao_estimada_minutos: s.duracao_estimada_minutos != null && s.duracao_estimada_minutos !== '' ? String(s.duracao_estimada_minutos) : '',
                    duracao_label: s.duracao_label || '',
                    valor: String(s.valor),
                    status: s.status,
                    clientbase_product_uuid: s.clientbase_product_uuid || '',
                    created_at: s.created_at || '',
                    has_adhesion_fee: !!s.has_adhesion_fee,
                    adhesion_fee: s.adhesion_fee != null && s.adhesion_fee !== '' ? String(s.adhesion_fee) : '',
                    first_payment_delay_mode: s.first_payment_delay_mode || '{{ \App\Models\Servico::FIRST_PAYMENT_DELAY_NONE }}',
                    first_payment_custom_date: s.first_payment_custom_date || '',
                    first_payment_delay_label: s.first_payment_delay_label || '',
                    redirect_after_payment_url: s.redirect_after_payment_url || '',
                };
            },
            toggleRowActions(id, $event, row) {
                if (this.openRowId === id) {
                    this.openRowId = null;
                    this.actionServico = null;
                    return;
                }
                this.openRowId = id;
                this.actionServico = row;
                const el = $event.currentTarget;
                const r = el.getBoundingClientRect();
                const w = 208;
                this.menuTop = r.bottom + 4;
                this.menuLeft = Math.min(window.innerWidth - w - 8, Math.max(8, r.right - w));
            },
            openCreate() {
                this.servicoModal = 'create';
                this.openRowId = null;
            },
            openShow(s) {
                this.formServico = this.normalizeServico(s);
                this.servicoModal = 'show';
                this.openRowId = null;
            },
            openEdit(s) {
                this.formServico = this.normalizeServico(s);
                this.servicoModal = 'edit';
                this.openRowId = null;
            },
            openDelete(s) {
                this.formServico = this.normalizeServico(s);
                this.servicoModal = 'delete';
                this.openRowId = null;
            },
        }"
        @keydown.escape.window="servicoModal = null; openRowId = null"
    >
        <x-ui.page>
            <div class="space-y-1">
                <h1 class="text-xl font-semibold tracking-tight text-slate-900">Meus serviços</h1>
                <p class="text-sm text-slate-500">Catálogo na tabela <code class="rounded bg-slate-100 px-1 text-xs">servicos</code> (duração estimada, preço e integração remota opcional).</p>
            </div>

            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('warning'))
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="status">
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
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Serviços cadastrados</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($totalServicos, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ number_format($servicosAtivos, 0, ',', '.') }} ativos · {{ number_format($servicosInativos, 0, ',', '.') }} inativos</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Com duração estimada</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($comDuracao, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Campo duração (minutos) preenchido</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Com SKU</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($comSku, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">De {{ number_format($totalServicos, 0, ',', '.') }} serviços</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Sincronizados (remoto)</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($sincronizadosRemoto, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs app-text-brand">UUID na ClientBase</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Valor médio (R$)</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($valorMedio, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Média do preço de tabela</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Duração média</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $duracaoMedia > 0 ? number_format($duracaoMedia, 0, ',', '.').' min' : '—' }}</p>
                    <p class="mt-2 text-xs text-slate-500">Só itens com duração informada</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                        </span>
                        <p class="text-sm font-medium">Serviço mais caro</p>
                    </div>
                    <p class="mt-3 text-lg font-semibold leading-snug text-neutral-950 line-clamp-2" title="{{ $servicoMaisCaro?->nome ?? '' }}">{{ $servicoMaisCaro?->nome ?? '—' }}</p>
                    <p class="mt-2 text-xs text-slate-500">Maior valor de tabela</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            @include('servicos.partials.catalog-painel', [
                'toolbarTitle' => 'Lista de serviços',
                'newButtonLabel' => 'Novo serviço',
                'emptyListMessage' => 'Nenhum serviço cadastrado.',
            ])
        </x-ui.page>
    </div>
</x-app-layout>
