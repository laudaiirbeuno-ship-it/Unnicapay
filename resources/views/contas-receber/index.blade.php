<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            contaModal: null,
            openRowId: null,
            actionConta: null,
            menuTop: 0,
            menuLeft: 0,
            search: '',
            statusFilter: '',
            formConta: {
                id: null,
                client_id: '',
                descricao: '',
                valor: '',
                data_vencimento: '',
                status: 'Pendente',
                forma_pagamento: 'PIX',
                data_pagamento: '',
            },
            filterConta(statusLabel, nome, id, valorBusca, descricao, formaPg) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                const matchSearch =
                    !q ||
                    (nome || '').toLowerCase().includes(q) ||
                    (descricao || '').toLowerCase().includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q) ||
                    (valorBusca || '').toLowerCase().includes(q) ||
                    (formaPg || '').toLowerCase().includes(q);
                const matchStatus = !this.statusFilter || statusLabel === this.statusFilter;
                return matchSearch && matchStatus;
            },
            normalizeConta(c) {
                if (!c) {
                    return { id: null, client_id: '', client_name: '', descricao: '', valor: '', data_vencimento: '', status: 'Pendente', forma_pagamento: 'PIX', data_pagamento: '' };
                }
                return {
                    id: c.id,
                    client_id: c.client_id ? String(c.client_id) : '',
                    client_name: c.client_name || '',
                    descricao: c.descricao || '',
                    valor: String(c.valor),
                    data_vencimento: c.data_vencimento,
                    status: c.status,
                    forma_pagamento: c.forma_pagamento || 'PIX',
                    data_pagamento: c.data_pagamento || '',
                };
            },
            toggleRowActions(id, $event, row) {
                if (this.openRowId === id) {
                    this.openRowId = null;
                    this.actionConta = null;
                    return;
                }
                this.openRowId = id;
                this.actionConta = row;
                const el = $event.currentTarget;
                const r = el.getBoundingClientRect();
                const w = 208;
                this.menuTop = r.bottom + 4;
                this.menuLeft = Math.min(window.innerWidth - w - 8, Math.max(8, r.right - w));
            },
            openCreate() {
                this.contaModal = 'create';
                this.openRowId = null;
                setTimeout(() => window.initMoneyMasks?.(), 50);
            },
            openShow(c) {
                this.formConta = this.normalizeConta(c);
                this.contaModal = 'show';
                this.openRowId = null;
            },
            openEdit(c) {
                this.formConta = this.normalizeConta(c);
                this.contaModal = 'edit';
                this.openRowId = null;
                setTimeout(() => window.initMoneyMasks?.(), 50);
            },
            openDelete(c) {
                this.formConta = this.normalizeConta(c);
                this.contaModal = 'delete';
                this.openRowId = null;
            },
        }"
        @keydown.escape.window="contaModal = null; openRowId = null"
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
                        <p class="text-sm font-medium">Total a receber</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $totalAReceber, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Soma de contas em aberto e vencidas</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Recebido no mês</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $recebidoMes, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs app-text-brand">Pagamentos confirmados no mês corrente</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Em aberto</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $emAberto, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Pendentes dentro do prazo</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Vencidas</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $vencidasValor, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Atrasadas ou marcadas como vencidas</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.merchant-analytics-block
                page-key="contas-receber"
                :extra-kpis="$extraKpis"
                :chart-payload="$chartDataStandard"
            />

            <x-ui.table-panel scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Lista de contas a receber</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input
                                type="search"
                                x-model="search"
                                placeholder="Buscar por cliente, descrição, ID, valor ou forma de pagamento…"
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
                        <a
                            href="{{ route('cobrancas.create') }}"
                            class="btn-outline-brand-glow min-h-[3rem] shrink-0 gap-2 px-4 text-base font-semibold sm:min-w-[11rem]"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Nova cobrança
                        </a>
                        <button
                            type="button"
                            class="btn-brand-glow inline-flex min-h-[3rem] shrink-0 items-center justify-center gap-2 rounded-xl px-6 text-base font-semibold sm:min-w-[11rem]"
                            @click="openCreate()"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Nova conta
                        </button>
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-brand-soft">
                    <thead class="app-thead-brand">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Cliente</th>
                            <th class="min-w-[8rem] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Descrição</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Data de vencimento</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Forma de pagamento</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Data de pagamento</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-soft bg-white text-sm">
                        @forelse ($contas as $c)
                            @php
                                $valorFmt = number_format((float) $c->valor, 2, ',', '.');
                                $valorBusca = 'r$ ' . $valorFmt;
                                $eff = $c->effectiveStatus();
                                $payload = [
                                    'id' => $c->id,
                                    'client_id' => $c->client_id,
                                    'client_name' => $c->client->name ?? '',
                                    'descricao' => $c->descricao,
                                    'valor' => (string) $c->valor,
                                    'data_vencimento' => $c->data_vencimento->format('Y-m-d'),
                                    'status' => $c->status,
                                    'forma_pagamento' => $c->forma_pagamento ?? 'PIX',
                                    'data_pagamento' => $c->data_pagamento ? $c->data_pagamento->format('Y-m-d') : '',
                                ];
                            @endphp
                            <tr
                                class="app-tr-hover-brand transition"
                                x-show="filterConta(@js($eff), @js($c->client->name ?? ''), @js((string) $c->id), @js($valorBusca), @js($c->descricao), @js($c->forma_pagamento ?? ''))"
                            >
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $c->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $c->client->name ?? '—' }}</td>
                                <td class="max-w-xs truncate px-4 py-3 text-slate-700" title="{{ $c->descricao }}">{{ $c->descricao }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">R$ {{ $valorFmt }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $c->data_vencimento->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">
                                    @if ($eff === \App\Models\Charge::STATUS_PAGO)
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800">Pago</span>
                                    @elseif ($eff === \App\Models\Charge::STATUS_PENDENTE)
                                        <span class="app-brand-badge">Pendente</span>
                                    @else
                                        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-800">Vencido</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $c->forma_pagamento ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $c->data_pagamento ? $c->data_pagamento->format('d/m/Y') : '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition app-icon-action-btn"
                                        @click.stop="toggleRowActions('cr{{ $c->id }}', $event, @js($payload))"
                                        aria-label="Ações"
                                        :aria-expanded="openRowId === 'cr{{ $c->id }}'"
                                    >
                                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-sm text-slate-500">Nenhuma conta a receber registrada.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($contas->hasPages())
                    <x-slot name="footer">
                        {{ $contas->links() }}
                    </x-slot>
                @endif
            </x-ui.table-panel>

            <template x-teleport="body">
                <div
                    x-show="openRowId !== null"
                    x-cloak
                    x-transition
                    class="app-actions-menu fixed z-[200] w-52 min-w-[13rem] rounded-xl bg-white p-1 app-actions-popover-border"
                    :style="`top:${menuTop}px;left:${menuLeft}px`"
                    @click.outside="openRowId = null; actionConta = null"
                >
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openShow(actionConta); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Ver detalhes</span>
                    </button>
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openEdit(actionConta); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Editar conta</span>
                    </button>
                    <form :action="actionConta ? `{{ url('contas-receber') }}/${actionConta.id}/gerar-pix` : '#'" method="post" class="contents" x-show="actionConta">
                        @csrf
                        <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openRowId = null">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                            <span>Gerar PIX</span>
                        </button>
                    </form>
                    <form :action="actionConta ? `{{ url('contas-receber') }}/${actionConta.id}/gerar-boleto` : '#'" method="post" class="contents" x-show="actionConta">
                        @csrf
                        <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openRowId = null">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Gerar boleto</span>
                        </button>
                    </form>
                    <form :action="actionConta ? `{{ url('contas-receber') }}/${actionConta.id}/marcar-pago` : '#'" method="post" class="contents" x-show="actionConta">
                        @csrf
                        <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openRowId = null">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Marcar como pago</span>
                        </button>
                    </form>
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-red-50 hover:text-red-700" @click="openDelete(actionConta); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-red-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Excluir conta</span>
                    </button>
                </div>
            </template>

            @include('contas-receber.modals.create')
            @include('contas-receber.modals.edit')
            @include('contas-receber.modals.show')
            @include('contas-receber.modals.delete')
        </x-ui.page>
    </div>
</x-app-layout>
