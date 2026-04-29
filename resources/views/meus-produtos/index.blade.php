<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            produtoModal: null,
            openRowId: null,
            actionProduto: null,
            menuTop: 0,
            menuLeft: 0,
            search: '',
            statusFilter: '',
            formProduto: {
                id: null,
                nome: '',
                description: '',
                sku: '',
                tipo: 'mensal',
                valor: '',
                status: 'ativo',
                clientbase_product_uuid: '',
                created_at: '',
                has_adhesion_fee: false,
                adhesion_fee: '',
                first_payment_delay_mode: '{{ \App\Models\Produto::FIRST_PAYMENT_DELAY_NONE }}',
                first_payment_custom_date: '',
                first_payment_delay_label: '',
                redirect_after_payment_url: '',
            },
            filterProduto(statusLabel, nome, id, tipoLabel, valorBusca, desc, sku, cbUuid) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                const hay = [nome, desc, sku, cbUuid, tipoLabel, valorBusca].map((s) => (s || '').toLowerCase()).join(' ');
                const matchSearch =
                    !q ||
                    hay.includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q);
                const matchStatus = !this.statusFilter || statusLabel === this.statusFilter;
                return matchSearch && matchStatus;
            },
            normalizeProduto(p) {
                if (!p) {
                    return { id: null, nome: '', description: '', sku: '', tipo: 'mensal', tipo_label: 'Mensal', valor: '', status: 'ativo', clientbase_product_uuid: '', created_at: '', has_adhesion_fee: false, adhesion_fee: '', first_payment_delay_mode: '{{ \App\Models\Produto::FIRST_PAYMENT_DELAY_NONE }}', first_payment_custom_date: '', first_payment_delay_label: '', redirect_after_payment_url: '' };
                }
                return {
                    id: p.id,
                    nome: p.nome || '',
                    description: p.description || '',
                    sku: p.sku || '',
                    tipo: p.tipo,
                    tipo_label: p.tipo_label || '',
                    valor: String(p.valor),
                    status: p.status,
                    clientbase_product_uuid: p.clientbase_product_uuid || '',
                    created_at: p.created_at || '',
                    has_adhesion_fee: !!p.has_adhesion_fee,
                    adhesion_fee: p.adhesion_fee != null && p.adhesion_fee !== '' ? String(p.adhesion_fee) : '',
                    first_payment_delay_mode: p.first_payment_delay_mode || '{{ \App\Models\Produto::FIRST_PAYMENT_DELAY_NONE }}',
                    first_payment_custom_date: p.first_payment_custom_date || '',
                    first_payment_delay_label: p.first_payment_delay_label || '',
                    redirect_after_payment_url: p.redirect_after_payment_url || '',
                };
            },
            toggleRowActions(id, $event, row) {
                if (this.openRowId === id) {
                    this.openRowId = null;
                    this.actionProduto = null;
                    return;
                }
                this.openRowId = id;
                this.actionProduto = row;
                const el = $event.currentTarget;
                const r = el.getBoundingClientRect();
                const w = 208;
                this.menuTop = r.bottom + 4;
                this.menuLeft = Math.min(window.innerWidth - w - 8, Math.max(8, r.right - w));
            },
            openCreate() {
                this.produtoModal = 'create';
                this.openRowId = null;
            },
            openShow(p) {
                this.formProduto = this.normalizeProduto(p);
                this.produtoModal = 'show';
                this.openRowId = null;
            },
            openEdit(p) {
                this.formProduto = this.normalizeProduto(p);
                this.produtoModal = 'edit';
                this.openRowId = null;
            },
            openDelete(p) {
                this.formProduto = this.normalizeProduto(p);
                this.produtoModal = 'delete';
                this.openRowId = null;
            },
        }"
        @keydown.escape.window="produtoModal = null; openRowId = null"
    >
        <x-ui.page>
            <div class="space-y-1">
                <h1 class="text-xl font-semibold tracking-tight text-slate-900">Meus produtos</h1>
                <p class="text-sm text-slate-500">Catálogo na tabela <code class="rounded bg-slate-100 px-1 text-xs">produtos</code> (cópia inicial a partir de <code class="rounded bg-slate-100 px-1 text-xs">planos</code> na migração). Usado nas cobranças ao escolher item.</p>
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
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        </span>
                        <p class="text-sm font-medium">Itens no catálogo</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($totalProdutos, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ number_format($produtosAtivos, 0, ',', '.') }} ativos · {{ number_format($produtosInativos, 0, ',', '.') }} inativos</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Com SKU</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($comSku, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">De {{ number_format($totalProdutos, 0, ',', '.') }} itens · identificação para integrações</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Sincronizados (remoto)</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($sincronizadosRemoto, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs app-text-brand">Com UUID de produto na ClientBase</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Com descrição</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($comDescricao, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Campo descrição preenchido</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Valor médio (R$)</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($valorMedio, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Média do preço de tabela dos itens</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                        </span>
                        <p class="text-sm font-medium">Item mais caro</p>
                    </div>
                    <p class="mt-3 text-lg font-semibold leading-snug text-neutral-950 line-clamp-2" title="{{ $produtoMaisCaro?->nome ?? '' }}">{{ $produtoMaisCaro?->nome ?? '—' }}</p>
                    <p class="mt-2 text-xs text-slate-500">Maior valor de tabela no catálogo</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            @include('produtos.partials.catalog-painel', [
                'toolbarTitle' => 'Lista de produtos',
                'newButtonLabel' => 'Novo produto',
                'emptyListMessage' => 'Nenhum produto cadastrado.',
            ])
        </x-ui.page>
    </div>
</x-app-layout>
