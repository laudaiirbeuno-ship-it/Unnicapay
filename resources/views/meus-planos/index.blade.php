<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            planoModal: null,
            openRowId: null,
            actionPlano: null,
            menuTop: 0,
            menuLeft: 0,
            search: '',
            statusFilter: '',
            formPlano: {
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
                first_payment_delay_mode: '{{ \App\Models\Plano::FIRST_PAYMENT_DELAY_NONE }}',
                first_payment_custom_date: '',
                first_payment_delay_label: '',
                redirect_after_payment_url: '',
            },
            filterPlano(statusLabel, nome, id, tipoLabel, valorBusca, desc, sku, cbUuid) {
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
            normalizePlano(p) {
                if (!p) {
                    return { id: null, nome: '', description: '', sku: '', tipo: 'mensal', tipo_label: 'Mensal', valor: '', status: 'ativo', clientbase_product_uuid: '', created_at: '', has_adhesion_fee: false, adhesion_fee: '', first_payment_delay_mode: '{{ \App\Models\Plano::FIRST_PAYMENT_DELAY_NONE }}', first_payment_custom_date: '', first_payment_delay_label: '', redirect_after_payment_url: '' };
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
                    first_payment_delay_mode: p.first_payment_delay_mode || '{{ \App\Models\Plano::FIRST_PAYMENT_DELAY_NONE }}',
                    first_payment_custom_date: p.first_payment_custom_date || '',
                    first_payment_delay_label: p.first_payment_delay_label || '',
                    redirect_after_payment_url: p.redirect_after_payment_url || '',
                };
            },
            toggleRowActions(id, $event, row) {
                if (this.openRowId === id) {
                    this.openRowId = null;
                    this.actionPlano = null;
                    return;
                }
                this.openRowId = id;
                this.actionPlano = row;
                const el = $event.currentTarget;
                const r = el.getBoundingClientRect();
                const w = 208;
                this.menuTop = r.bottom + 4;
                this.menuLeft = Math.min(window.innerWidth - w - 8, Math.max(8, r.right - w));
            },
            openCreate() {
                this.planoModal = 'create';
                this.openRowId = null;
            },
            openShow(p) {
                this.formPlano = this.normalizePlano(p);
                this.planoModal = 'show';
                this.openRowId = null;
            },
            openEdit(p) {
                this.formPlano = this.normalizePlano(p);
                this.planoModal = 'edit';
                this.openRowId = null;
            },
            openDelete(p) {
                this.formPlano = this.normalizePlano(p);
                this.planoModal = 'delete';
                this.openRowId = null;
            },
        }"
        @keydown.escape.window="planoModal = null; openRowId = null"
    >
        <x-ui.page>
            <div class="space-y-1">
                <h1 class="text-xl font-semibold tracking-tight text-slate-900">Meus planos</h1>
                <p class="text-sm text-slate-500">Métricas de assinaturas e MRR. Os planos vivem na tabela <code class="rounded bg-slate-100 px-1 text-xs">planos</code> e ligam-se às assinaturas.</p>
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
                        <p class="text-sm font-medium">Planos no catálogo</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($totalPlanos, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Itens cadastrados (ativos + inativos)</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Planos ativos</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($planosAtivos, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs app-text-brand">Disponíveis para novas assinaturas</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 5a3 3 0 105.356-1.857M7 20v-2c0-.656-.126-1.283-.356-1.857m0 0a3 3 0 105.356-1.857"/></svg>
                        </span>
                        <p class="text-sm font-medium">Assinaturas ativas</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($assinaturasAtivas, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Com plano vinculado · {{ number_format($assinaturasPausadas, 0, ',', '.') }} em pausa · {{ number_format(max(0, $assinaturasComPlano - $assinaturasAtivas - $assinaturasPausadas), 0, ',', '.') }} outras</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">MRR estimado</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $receitaMrr, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Assinaturas ativas com plano, normalizado para mensal</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Plano com mais clientes</p>
                    </div>
                    <p class="mt-3 text-lg font-semibold leading-snug text-neutral-950 line-clamp-2" title="{{ $planoMaisVendido?->nome ?? '' }}">{{ $planoMaisVendido?->nome ?? '—' }}</p>
                    <p class="mt-2 text-xs text-slate-500">Por assinaturas ativas distintas por cliente</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            @include('planos.partials.catalog-painel', [
                'toolbarTitle' => 'Lista de planos',
                'newButtonLabel' => 'Novo plano',
                'emptyListMessage' => 'Nenhum plano cadastrado.',
            ])
        </x-ui.page>
    </div>
</x-app-layout>
