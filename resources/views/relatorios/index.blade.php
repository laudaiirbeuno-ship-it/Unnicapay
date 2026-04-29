@php
    $defaultCodigoTipo = array_key_first($tiposRelatorio);
@endphp
<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            relatorioModal: null,
            openRowId: null,
            actionRelatorio: null,
            menuTop: 0,
            menuLeft: 0,
            search: '',
            formRelatorio: {
                id: null,
                codigo_tipo: @js($defaultCodigoTipo),
                escopo: 'todos_clientes',
                client_id: '',
                client_ids: [],
                periodo_inicio: '',
                periodo_fim: '',
                tipo_relatorio: '',
                rotulo_escopo: '',
                label_escopo: '',
                periodo_label: '',
                emitido_em: '',
                receita_total: '',
                total_clientes: '',
                taxa_inadimplencia: '',
                total_cobrancas: '',
                cobrancas_pagas_quantidade: '',
                cobrancas_aberto_quantidade: '',
                valor_em_aberto: '',
                ticket_medio_periodo: '',
                percentual_adimplencia: '',
            },
            filterRelatorio(tipo, id, periodoLabel, escopo, rotulo) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                return (
                    !q ||
                    (tipo || '').toLowerCase().includes(q) ||
                    (escopo || '').toLowerCase().includes(q) ||
                    (rotulo || '').toLowerCase().includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q) ||
                    (periodoLabel || '').toLowerCase().includes(q)
                );
            },
            normalizeRelatorio(r) {
                if (!r) {
                    return {
                        id: null,
                        codigo_tipo: @js($defaultCodigoTipo),
                        escopo: 'todos_clientes',
                        client_id: '',
                        client_ids: [],
                        periodo_inicio: '',
                        periodo_fim: '',
                        tipo_relatorio: '',
                        rotulo_escopo: '',
                        label_escopo: '',
                        periodo_label: '',
                        emitido_em: '',
                        receita_total: '',
                        total_clientes: '',
                        taxa_inadimplencia: '',
                        total_cobrancas: '',
                        cobrancas_pagas_quantidade: '',
                        cobrancas_aberto_quantidade: '',
                        valor_em_aberto: '',
                        ticket_medio_periodo: '',
                        percentual_adimplencia: '',
                    };
                }
                const ids = Array.isArray(r.client_ids_grupo) ? r.client_ids_grupo.map(String) : [];
                return {
                    id: r.id,
                    codigo_tipo: r.codigo_tipo || @js($defaultCodigoTipo),
                    escopo: r.escopo || 'todos_clientes',
                    client_id: r.client_id != null ? String(r.client_id) : '',
                    client_ids: ids,
                    periodo_inicio: r.periodo_inicio,
                    periodo_fim: r.periodo_fim,
                    tipo_relatorio: r.tipo_relatorio || '',
                    rotulo_escopo: r.rotulo_escopo || '',
                    label_escopo: r.label_escopo || '',
                    periodo_label: r.periodo_label || '',
                    emitido_em: r.emitido_em || '',
                    receita_total: String(r.receita_total ?? ''),
                    total_clientes: String(r.total_clientes ?? ''),
                    taxa_inadimplencia: String(r.taxa_inadimplencia ?? ''),
                    total_cobrancas: String(r.total_cobrancas ?? '0'),
                    cobrancas_pagas_quantidade: String(r.cobrancas_pagas_quantidade ?? '0'),
                    cobrancas_aberto_quantidade: String(r.cobrancas_aberto_quantidade ?? '0'),
                    valor_em_aberto: String(r.valor_em_aberto ?? '0'),
                    ticket_medio_periodo: String(r.ticket_medio_periodo ?? '0'),
                    percentual_adimplencia: String(r.percentual_adimplencia ?? '0'),
                };
            },
            toggleRowActions(id, $event, row) {
                if (this.openRowId === id) {
                    this.openRowId = null;
                    this.actionRelatorio = null;
                    return;
                }
                this.openRowId = id;
                this.actionRelatorio = row;
                const el = $event.currentTarget;
                const r = el.getBoundingClientRect();
                const w = 208;
                this.menuTop = r.bottom + 4;
                this.menuLeft = Math.min(window.innerWidth - w - 8, Math.max(8, r.right - w));
            },
            openCreate() {
                this.formRelatorio = this.normalizeRelatorio(null);
                this.formRelatorio.codigo_tipo = @js($defaultCodigoTipo);
                this.formRelatorio.escopo = 'todos_clientes';
                this.relatorioModal = 'create';
                this.openRowId = null;
            },
            openShow(r) {
                this.formRelatorio = this.normalizeRelatorio(r);
                this.relatorioModal = 'show';
                this.openRowId = null;
            },
            openEdit(r) {
                this.formRelatorio = this.normalizeRelatorio(r);
                this.relatorioModal = 'edit';
                this.openRowId = null;
            },
            openDelete(r) {
                this.formRelatorio = this.normalizeRelatorio(r);
                this.relatorioModal = 'delete';
                this.openRowId = null;
            },
        }"
        @if ($errors->any())
            x-init="relatorioModal = 'create'"
        @endif
        @keydown.escape.window="relatorioModal = null; openRowId = null"
    >
        <x-ui.page>
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    {{ session('success') }}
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
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Receita mensal</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($receitaMensal, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Cobranças liquidadas em {{ now()->format('m/Y') }}</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Clientes ativos</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($clientesAtivos, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs app-text-brand">{{ $pctAtivosSobreTotal }}% do total · sem inadimplência</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Taxa de inadimplência</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($taxaInadimplenciaPct, 1, ',', '.') }}%</p>
                    <p class="mt-2 text-xs text-slate-500">Sobre a base total de clientes</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Ticket médio</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($ticketMedio, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Média por cobrança paga no mês</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.metrics-grid>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Relatórios gerados</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($totalRelatoriosGerados, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Histórico na central de relatórios</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Emitidos no mês</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($relatoriosEmitidosMes, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ now()->format('m/Y') }}</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Receita consolidada (relatórios do mês)</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($valorTotalReceitaRelatoriosMes, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Soma dos relatórios emitidos no mês</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                        </span>
                        <p class="text-sm font-medium">Cobranças analisadas (mês)</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($cobrancasAnalisadasMes, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Soma das quantidades nos relatórios do mês</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.relatorios-charts-block :chart-payload="$relatoriosChartData" />

            @if ($ultimoRelatorio)
                <p class="rounded-xl border border-slate-200/90 bg-slate-50/90 px-4 py-3 text-xs text-slate-600">
                    Último relatório emitido:
                    <strong class="text-slate-800">{{ $ultimoRelatorio->tipo_relatorio }}</strong>
                    · {{ $ultimoRelatorio->created_at->format('d/m/Y H:i') }}
                    · escopo: {{ $ultimoRelatorio->labelEscopo() }}
                </p>
            @endif

            <x-ui.table-panel scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Central de relatórios</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input
                                type="search"
                                x-model="search"
                                placeholder="Buscar por tipo, escopo, alvo, ID ou período…"
                                class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 app-input-focus focus:outline-none"
                            />
                        </div>
                        <button
                            type="button"
                            class="btn-brand-glow inline-flex min-h-[3rem] shrink-0 items-center justify-center gap-2 rounded-xl px-6 text-base font-semibold sm:min-w-[12rem]"
                            @click="openCreate()"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Novo relatório
                        </button>
                    </div>
                </x-slot>

                <div class="overflow-x-auto">
                    <table class="min-w-[1100px] w-full divide-y divide-blue-100">
                        <thead class="bg-blue-50/90">
                            <tr>
                                <th class="whitespace-nowrap px-3 py-3 text-left text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                                <th class="whitespace-nowrap px-3 py-3 text-left text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">Emitido</th>
                                <th class="min-w-[10rem] px-3 py-3 text-left text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">Tipo</th>
                                <th class="whitespace-nowrap px-3 py-3 text-left text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">Escopo</th>
                                <th class="min-w-[9rem] px-3 py-3 text-left text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">Alvo</th>
                                <th class="whitespace-nowrap px-3 py-3 text-left text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">Período</th>
                                <th class="whitespace-nowrap px-3 py-3 text-right text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">Qtd. cob.</th>
                                <th class="whitespace-nowrap px-3 py-3 text-right text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">Pagas</th>
                                <th class="whitespace-nowrap px-3 py-3 text-right text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">Aberto</th>
                                <th class="whitespace-nowrap px-3 py-3 text-right text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">Receita</th>
                                <th class="whitespace-nowrap px-3 py-3 text-right text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">R$ aberto</th>
                                <th class="whitespace-nowrap px-3 py-3 text-right text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">Ticket</th>
                                <th class="whitespace-nowrap px-3 py-3 text-right text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">Cli.</th>
                                <th class="whitespace-nowrap px-3 py-3 text-right text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">% adimp.</th>
                                <th class="whitespace-nowrap px-3 py-3 text-right text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">% inad.</th>
                                <th class="whitespace-nowrap px-3 py-3 text-right text-[0.65rem] font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50 bg-white text-xs sm:text-sm">
                            @forelse ($relatorios as $rel)
                                @php
                                    $periodoLabel = $rel->periodo_inicio->format('d/m/Y') . ' – ' . $rel->periodo_fim->format('d/m/Y');
                                    $codigo = $rel->codigo_tipo ?? \App\Models\Relatorio::CODIGO_RESUMO_FINANCEIRO;
                                    $escopo = $rel->escopo ?? \App\Models\Relatorio::ESCOPO_TODOS_CLIENTES;
                                    $grupoIds = $rel->client_ids_grupo ?? [];
                                    $payloadRel = [
                                        'id' => $rel->id,
                                        'codigo_tipo' => $codigo,
                                        'escopo' => $escopo,
                                        'client_id' => $rel->client_id,
                                        'client_ids_grupo' => $grupoIds,
                                        'periodo_inicio' => $rel->periodo_inicio->format('Y-m-d'),
                                        'periodo_fim' => $rel->periodo_fim->format('Y-m-d'),
                                        'tipo_relatorio' => $rel->tipo_relatorio,
                                        'rotulo_escopo' => $rel->rotulo_escopo ?? '—',
                                        'label_escopo' => $rel->labelEscopo(),
                                        'periodo_label' => $periodoLabel,
                                        'emitido_em' => $rel->created_at->format('d/m/Y H:i'),
                                        'receita_total' => (string) $rel->receita_total,
                                        'total_clientes' => (string) $rel->total_clientes,
                                        'taxa_inadimplencia' => (string) $rel->taxa_inadimplencia,
                                        'total_cobrancas' => (string) ($rel->total_cobrancas ?? 0),
                                        'cobrancas_pagas_quantidade' => (string) ($rel->cobrancas_pagas_quantidade ?? 0),
                                        'cobrancas_aberto_quantidade' => (string) ($rel->cobrancas_aberto_quantidade ?? 0),
                                        'valor_em_aberto' => (string) ($rel->valor_em_aberto ?? 0),
                                        'ticket_medio_periodo' => (string) ($rel->ticket_medio_periodo ?? 0),
                                        'percentual_adimplencia' => (string) ($rel->percentual_adimplencia ?? 0),
                                    ];
                                @endphp
                                <tr
                                    class="transition hover:bg-blue-50/50"
                                    x-show="filterRelatorio(@js($rel->tipo_relatorio), @js((string) $rel->id), @js($periodoLabel), @js($rel->labelEscopo()), @js($rel->rotulo_escopo ?? ''))"
                                >
                                    <td class="whitespace-nowrap px-3 py-2.5 font-medium text-slate-800">#{{ str_pad((string) $rel->id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-slate-700">{{ $rel->created_at->format('d/m/y H:i') }}</td>
                                    <td class="max-w-[12rem] truncate px-3 py-2.5 text-slate-700" title="{{ $rel->tipo_relatorio }}">{{ $rel->tipo_relatorio }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-slate-700">{{ $rel->labelEscopo() }}</td>
                                    <td class="max-w-[10rem] truncate px-3 py-2.5 text-slate-700" title="{{ $rel->rotulo_escopo }}">{{ $rel->rotulo_escopo ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-slate-700">{{ $periodoLabel }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-slate-700">{{ number_format((int) ($rel->total_cobrancas ?? 0), 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-slate-700">{{ number_format((int) ($rel->cobrancas_pagas_quantidade ?? 0), 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-slate-700">{{ number_format((int) ($rel->cobrancas_aberto_quantidade ?? 0), 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right font-medium text-slate-800">R$ {{ number_format((float) $rel->receita_total, 2, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-slate-700">R$ {{ number_format((float) ($rel->valor_em_aberto ?? 0), 2, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-slate-700">R$ {{ number_format((float) ($rel->ticket_medio_periodo ?? 0), 2, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-slate-700">{{ number_format($rel->total_clientes, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-slate-700">{{ number_format((float) ($rel->percentual_adimplencia ?? 0), 1, ',', '.') }}%</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-slate-700">{{ number_format((float) $rel->taxa_inadimplencia, 1, ',', '.') }}%</td>
                                    <td class="px-3 py-2.5 text-right">
                                        <button
                                            type="button"
                                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition app-icon-action-btn"
                                            @click.stop="toggleRowActions('r{{ $rel->id }}', $event, @js($payloadRel))"
                                            aria-label="Ações do relatório"
                                            :aria-expanded="openRowId === 'r{{ $rel->id }}'"
                                        >
                                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="16" class="px-4 py-8 text-center text-sm text-slate-500">Nenhum relatório gerado. Utilize «Novo relatório» para criar um consolidado avançado.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($relatorios->hasPages())
                    <x-slot name="footer">
                        {{ $relatorios->links() }}
                    </x-slot>
                @endif
            </x-ui.table-panel>

            <template x-teleport="body">
                <div
                    x-show="openRowId !== null"
                    x-cloak
                    x-transition
                    class="app-actions-menu fixed z-[200] w-52 min-w-[13rem] rounded-xl border border-blue-200/90 bg-white p-1 shadow-xl shadow-slate-900/10 ring-1 ring-blue-100/80"
                    :style="`top:${menuTop}px;left:${menuLeft}px`"
                    @click.outside="openRowId = null; actionRelatorio = null"
                >
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openShow(actionRelatorio); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Ver detalhes</span>
                    </button>
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openEdit(actionRelatorio); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Editar / recalcular</span>
                    </button>
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-red-50 hover:text-red-700" @click="openDelete(actionRelatorio); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-red-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Excluir relatório</span>
                    </button>
                </div>
            </template>

            @include('relatorios.modals.create')
            @include('relatorios.modals.edit')
            @include('relatorios.modals.show')
            @include('relatorios.modals.delete')
        </x-ui.page>
    </div>
</x-app-layout>
