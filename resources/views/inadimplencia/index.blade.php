<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            inadimplenciaModal: null,
            openRowId: null,
            actionInadimplencia: null,
            menuTop: 0,
            menuLeft: 0,
            search: '',
            statusFilter: '',
            formInadimplencia: {
                id: null,
                client_id: '',
                client_name: '',
                valor_em_atraso: '',
                dias_em_atraso: '',
                ultima_cobranca_enviada: '',
                status: 'cobrando',
                is_auto_generated: false,
            },
            filterInadimplencia(statusLabel, nome, id, valorBusca) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                const matchSearch =
                    !q ||
                    (nome || '').toLowerCase().includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q) ||
                    (valorBusca || '').toLowerCase().includes(q);
                const matchStatus = !this.statusFilter || statusLabel === this.statusFilter;
                return matchSearch && matchStatus;
            },
            normalizeInadimplencia(r) {
                if (!r) {
                    return { id: null, client_id: '', client_name: '', valor_em_atraso: '', dias_em_atraso: '', ultima_cobranca_enviada: '', status: 'cobrando', is_auto_generated: false };
                }
                return {
                    id: r.id,
                    client_id: String(r.client_id),
                    client_name: r.client_name || '',
                    valor_em_atraso: String(r.valor_em_atraso),
                    dias_em_atraso: String(r.dias_em_atraso),
                    ultima_cobranca_enviada: r.ultima_cobranca_enviada || '',
                    status: r.status,
                    is_auto_generated: !!r.is_auto_generated,
                };
            },
            toggleRowActions(id, $event, row) {
                if (this.openRowId === id) {
                    this.openRowId = null;
                    this.actionInadimplencia = null;
                    return;
                }
                this.openRowId = id;
                this.actionInadimplencia = row;
                const el = $event.currentTarget;
                const r = el.getBoundingClientRect();
                const w = 208;
                this.menuTop = r.bottom + 4;
                this.menuLeft = Math.min(window.innerWidth - w - 8, Math.max(8, r.right - w));
            },
            openShow(r) {
                this.formInadimplencia = this.normalizeInadimplencia(r);
                this.inadimplenciaModal = 'show';
                this.openRowId = null;
            },
            openEdit(r) {
                if (r && r.is_auto_generated) {
                    return;
                }
                this.formInadimplencia = this.normalizeInadimplencia(r);
                this.inadimplenciaModal = 'edit';
                this.openRowId = null;
            },
            openDelete(r) {
                if (r && r.is_auto_generated) {
                    return;
                }
                this.formInadimplencia = this.normalizeInadimplencia(r);
                this.inadimplenciaModal = 'delete';
                this.openRowId = null;
            },
        }"
        @keydown.escape.window="inadimplenciaModal = null; openRowId = null"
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
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Total de inadimplentes</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($totalInadimplentes, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $pctInadimplentesSobreClientes }}% dos clientes cadastrados</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Valor total em atraso</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($valorTotalAtraso, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Soma dos valores em aberto listados</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Tempo médio de atraso</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($tempoMedioAtraso, 0, ',', '.') }} <span class="text-lg font-medium text-slate-600">dias</span></p>
                    <p class="mt-2 text-xs app-text-brand">Média entre os registros da lista</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Recuperação no mês</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($recuperacaoMes, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Pagamentos recebidos no mês (clientes da lista)</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.merchant-analytics-block
                page-key="inadimplencias"
                :extra-kpis="$extraKpis"
                :chart-payload="$chartDataStandard"
            />

            <x-ui.table-panel id="negativar" class="scroll-mt-24" scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Lista de devedores</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input
                                type="search"
                                x-model="search"
                                placeholder="Buscar por cliente, ID ou valor em atraso…"
                                class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 app-input-focus focus:outline-none"
                            />
                        </div>
                        <select
                            x-model="statusFilter"
                            class="min-h-[2.5rem] w-full min-w-0 flex-1 rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-8 text-sm text-slate-800 app-input-focus focus:outline-none sm:min-w-[12rem] sm:flex-1"
                        >
                            <option value="">Todos os status</option>
                            <option value="Cobrando">Cobrando</option>
                            <option value="Negativado">Negativado</option>
                        </select>
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-blue-100">
                    <thead class="bg-blue-50/90">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Cliente</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor em atraso</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Dias em atraso</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Última cobrança enviada</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white text-sm">
                        @forelse ($inadimplencias as $row)
                            @php
                                $valorFmt = number_format((float) $row->valor_em_atraso, 2, ',', '.');
                                $valorBusca = 'r$ ' . $valorFmt;
                                $statusLabel = $row->status === \App\Models\Inadimplencia::STATUS_NEGATIVADO ? 'Negativado' : 'Cobrando';
                                $payload = [
                                    'id' => $row->id,
                                    'client_id' => $row->client_id,
                                    'client_name' => $row->client->name ?? '',
                                    'valor_em_atraso' => (string) $row->valor_em_atraso,
                                    'dias_em_atraso' => (string) $row->dias_em_atraso,
                                    'ultima_cobranca_enviada' => $row->ultima_cobranca_enviada?->format('Y-m-d') ?? '',
                                    'status' => $row->status,
                                    'is_auto_generated' => (bool) $row->is_auto_generated,
                                ];
                            @endphp
                            <tr
                                class="transition hover:bg-blue-50/50"
                                x-show="filterInadimplencia(@js($statusLabel), @js($row->client->name ?? ''), @js((string) $row->id), @js($valorBusca))"
                            >
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $row->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $row->client->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-700">R$ {{ $valorFmt }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ number_format($row->dias_em_atraso, 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $row->ultima_cobranca_enviada ? $row->ultima_cobranca_enviada->format('d/m/Y') : '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($row->status === \App\Models\Inadimplencia::STATUS_NEGATIVADO)
                                        <span class="rounded-full bg-slate-200 px-2 py-1 text-xs font-medium text-slate-800">Negativado</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-900">Cobrando</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition app-icon-action-btn"
                                        @click.stop="toggleRowActions('i{{ $row->id }}', $event, @js($payload))"
                                        aria-label="Ações do registro"
                                        :aria-expanded="openRowId === 'i{{ $row->id }}'"
                                    >
                                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">Nenhum registro de inadimplência.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($inadimplencias->hasPages())
                    <x-slot name="footer">
                        {{ $inadimplencias->links() }}
                    </x-slot>
                @endif
            </x-ui.table-panel>

            <template x-teleport="body">
                <div
                    x-show="openRowId !== null"
                    x-cloak
                    x-transition
                    class="app-actions-menu fixed z-[200] w-60 min-w-[15rem] max-w-[calc(100vw-1rem)] rounded-xl border border-blue-200/90 bg-white p-1 shadow-xl shadow-slate-900/10 ring-1 ring-blue-100/80"
                    :style="`top:${menuTop}px;left:${menuLeft}px`"
                    @click.outside="openRowId = null; actionInadimplencia = null"
                >
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openShow(actionInadimplencia); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Ver detalhes</span>
                    </button>
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" x-show="actionInadimplencia && !actionInadimplencia.is_auto_generated" @click="openEdit(actionInadimplencia); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Editar registro</span>
                    </button>
                    <form :action="actionInadimplencia ? `{{ url('/inadimplencias') }}/${actionInadimplencia.id}/cobranca-automatica` : '#'" method="post" class="contents" x-show="actionInadimplencia">
                        @csrf
                        <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openRowId = null">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Enviar cobrança automática</span>
                        </button>
                    </form>
                    <form :action="actionInadimplencia ? `{{ url('/inadimplencias') }}/${actionInadimplencia.id}/whatsapp` : '#'" method="post" class="contents" x-show="actionInadimplencia">
                        @csrf
                        <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-800" @click="openRowId = null">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-emerald-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                            <span>Enviar WhatsApp</span>
                        </button>
                    </form>
                    <form :action="actionInadimplencia ? `{{ url('/inadimplencias') }}/${actionInadimplencia.id}/email` : '#'" method="post" class="contents" x-show="actionInadimplencia">
                        @csrf
                        <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openRowId = null">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>Enviar e-mail</span>
                        </button>
                    </form>
                    <form :action="actionInadimplencia ? `{{ url('/inadimplencias') }}/${actionInadimplencia.id}/negativado` : '#'" method="post" class="contents" x-show="actionInadimplencia && actionInadimplencia.status === 'cobrando'">
                        @csrf
                        <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-slate-100 hover:text-slate-900" @click="openRowId = null">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-slate-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Marcar como negativado</span>
                        </button>
                    </form>
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-red-50 hover:text-red-700" x-show="actionInadimplencia && !actionInadimplencia.is_auto_generated" @click="openDelete(actionInadimplencia); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-red-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Excluir registro</span>
                    </button>
                </div>
            </template>

            @include('inadimplencia.modals.edit')
            @include('inadimplencia.modals.show')
            @include('inadimplencia.modals.delete')
        </x-ui.page>
    </div>
</x-app-layout>
