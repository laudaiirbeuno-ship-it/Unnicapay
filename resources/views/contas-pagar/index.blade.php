<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            pagarModal: null,
            openRowId: null,
            actionPagar: null,
            menuTop: 0,
            menuLeft: 0,
            search: '',
            statusFilter: '',
            formPagar: {
                id: null,
                fornecedor: '',
                document_number: '',
                supplier_document: '',
                descricao: '',
                notes: '',
                valor: '',
                discount_amount: '0',
                interest_amount: '0',
                data_vencimento: '',
                status: 'Pendente',
                effective_status: 'Pendente',
                data_pagamento: '',
                payment_method: '',
                categoria: 'Outro',
                clientbase_accounts_payable_uuid: '',
            },
            filterPagar(statusLabel, fornecedor, id, valorBusca, descricao, docNum, supDoc, notes) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                const matchSearch =
                    !q ||
                    (fornecedor || '').toLowerCase().includes(q) ||
                    (descricao || '').toLowerCase().includes(q) ||
                    (docNum || '').toLowerCase().includes(q) ||
                    (supDoc || '').toLowerCase().includes(q) ||
                    (notes || '').toLowerCase().includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q) ||
                    (valorBusca || '').toLowerCase().includes(q);
                const matchStatus = !this.statusFilter || statusLabel === this.statusFilter;
                return matchSearch && matchStatus;
            },
            normalizePagar(p) {
                if (!p) {
                    return {
                        id: null,
                        fornecedor: '',
                        document_number: '',
                        supplier_document: '',
                        descricao: '',
                        notes: '',
                        valor: '',
                        discount_amount: '0',
                        interest_amount: '0',
                        data_vencimento: '',
                        status: 'Pendente',
                        effective_status: 'Pendente',
                        data_pagamento: '',
                        payment_method: '',
                        categoria: 'Outro',
                        clientbase_accounts_payable_uuid: '',
                    };
                }
                return {
                    id: p.id,
                    fornecedor: p.fornecedor || '',
                    document_number: p.document_number || '',
                    supplier_document: p.supplier_document || '',
                    descricao: p.descricao || '',
                    notes: p.notes || '',
                    valor: String(p.valor),
                    discount_amount: p.discount_amount != null ? String(p.discount_amount) : '0',
                    interest_amount: p.interest_amount != null ? String(p.interest_amount) : '0',
                    data_vencimento: p.data_vencimento,
                    status: p.status,
                    effective_status: p.effective_status || p.status,
                    data_pagamento: p.data_pagamento || '',
                    payment_method: p.payment_method || '',
                    categoria: p.categoria || 'Outro',
                    clientbase_accounts_payable_uuid: p.clientbase_accounts_payable_uuid || '',
                };
            },
            toggleRowActions(id, $event, row) {
                if (this.openRowId === id) {
                    this.openRowId = null;
                    this.actionPagar = null;
                    return;
                }
                this.openRowId = id;
                this.actionPagar = row;
                const el = $event.currentTarget;
                const r = el.getBoundingClientRect();
                const w = 208;
                this.menuTop = r.bottom + 4;
                this.menuLeft = Math.min(window.innerWidth - w - 8, Math.max(8, r.right - w));
            },
            openCreate() {
                this.pagarModal = 'create';
                this.openRowId = null;
                setTimeout(() => window.initMoneyMasks?.(), 50);
            },
            openShow(p) {
                this.formPagar = this.normalizePagar(p);
                this.pagarModal = 'show';
                this.openRowId = null;
            },
            openEdit(p) {
                this.formPagar = this.normalizePagar(p);
                this.pagarModal = 'edit';
                this.openRowId = null;
                setTimeout(() => window.initMoneyMasks?.(), 50);
            },
            openDelete(p) {
                this.formPagar = this.normalizePagar(p);
                this.pagarModal = 'delete';
                this.openRowId = null;
            },
        }"
        @keydown.escape.window="pagarModal = null; openRowId = null"
    >
        <x-ui.page>
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    {{ session('success') }}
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
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-1a2 2 0 00-2-2H9a2 2 0 00-2 2v1z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Total a pagar</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $totalAPagar, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Contas em aberto e vencidas</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Pago no mês</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $pagoMes, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs app-text-brand">Pagamentos no mês corrente</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Em aberto</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $emAberto, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Dentro do prazo</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Vencidas</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $vencidasValor, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Atrasadas ou vencidas</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.merchant-analytics-block
                page-key="contas-pagar"
                :extra-kpis="$extraKpis"
                :chart-payload="$chartDataStandard"
            />

            <x-ui.table-panel scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Lista de contas a pagar</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input
                                type="search"
                                x-model="search"
                                placeholder="Fornecedor, descrição, NF, CPF/CNPJ, notas, ID ou valor…"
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
                            Nova conta
                        </button>
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-brand-soft">
                    <thead class="app-thead-brand">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Fornecedor</th>
                            <th class="min-w-[8rem] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Descrição</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor / líquido</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">NF / doc.</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">CPF/CNPJ</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Vencimento</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Pagamento</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Meio</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Categoria</th>
                            <th class="min-w-[6rem] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Ref. sinc.</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-soft bg-white text-sm">
                        @forelse ($contas as $c)
                            @php
                                $valorFmt = number_format((float) $c->valor, 2, ',', '.');
                                $valorBusca = 'r$ ' . $valorFmt;
                                $disc = (float) $c->discount_amount;
                                $juros = (float) $c->interest_amount;
                                $liq = max(0, round((float) $c->valor - $disc + $juros, 2));
                                $liqFmt = number_format($liq, 2, ',', '.');
                                $eff = $c->effectiveStatus();
                                $digits = preg_replace('/\D+/', '', (string) ($c->supplier_document ?? ''));
                                $docFornec = $digits;
                                if (strlen($digits) === 11) {
                                    $docFornec = substr($digits, 0, 3) . '.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-' . substr($digits, 9, 2);
                                } elseif (strlen($digits) === 14) {
                                    $docFornec = substr($digits, 0, 2) . '.' . substr($digits, 2, 3) . '.' . substr($digits, 5, 3) . '/' . substr($digits, 8, 4) . '-' . substr($digits, 12, 2);
                                }
                                $payload = [
                                    'id' => $c->id,
                                    'fornecedor' => $c->fornecedor,
                                    'document_number' => $c->document_number,
                                    'supplier_document' => $c->supplier_document,
                                    'descricao' => $c->descricao,
                                    'notes' => $c->notes,
                                    'valor' => (string) $c->valor,
                                    'discount_amount' => (string) $c->discount_amount,
                                    'interest_amount' => (string) $c->interest_amount,
                                    'data_vencimento' => $c->data_vencimento->format('Y-m-d'),
                                    'status' => $c->status,
                                    'effective_status' => $eff,
                                    'data_pagamento' => $c->data_pagamento ? $c->data_pagamento->format('Y-m-d') : '',
                                    'payment_method' => $c->payment_method,
                                    'categoria' => $c->categoria,
                                    'clientbase_accounts_payable_uuid' => $c->clientbase_accounts_payable_uuid,
                                ];
                            @endphp
                            <tr
                                class="app-tr-hover-brand transition"
                                x-show="filterPagar(@js($eff), @js($c->fornecedor), @js((string) $c->id), @js($valorBusca), @js($c->descricao), @js((string) ($c->document_number ?? '')), @js((string) ($c->supplier_document ?? '')), @js((string) ($c->notes ?? '')))"
                            >
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $c->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $c->fornecedor }}</td>
                                <td class="max-w-[10rem] truncate px-4 py-3 text-slate-700" title="{{ $c->descricao }}">{{ $c->descricao }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                    <span class="font-medium">R$ {{ $valorFmt }}</span>
                                    @if ($disc > 0 || $juros > 0)
                                        <span class="mt-0.5 block text-xs text-slate-500">Líq. R$ {{ $liqFmt }}</span>
                                    @endif
                                </td>
                                <td class="max-w-[6rem] truncate px-4 py-3 text-slate-600" title="{{ $c->document_number }}">{{ $c->document_number ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600">{{ $docFornec !== '' ? $docFornec : '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $c->data_vencimento->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">
                                    @if ($eff === \App\Models\ContaPagar::STATUS_PAGO)
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800">Pago</span>
                                    @elseif ($eff === \App\Models\ContaPagar::STATUS_PENDENTE)
                                        <span class="app-brand-badge">Pendente</span>
                                    @else
                                        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-800">Vencido</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $c->data_pagamento ? $c->data_pagamento->format('d/m/Y') : '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $c->payment_method ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $c->categoria }}</td>
                                <td class="max-w-[7rem] truncate px-4 py-3 font-mono text-[0.65rem] text-slate-500" title="{{ $c->clientbase_accounts_payable_uuid }}">
                                    {{ $c->clientbase_accounts_payable_uuid ? \Illuminate\Support\Str::limit($c->clientbase_accounts_payable_uuid, 14, '…') : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition app-icon-action-btn"
                                        @click.stop="toggleRowActions('cp{{ $c->id }}', $event, @js($payload))"
                                        aria-label="Ações"
                                        :aria-expanded="openRowId === 'cp{{ $c->id }}'"
                                    >
                                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="px-4 py-8 text-center text-sm text-slate-500">Nenhuma conta a pagar registrada.</td>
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
                    @click.outside="openRowId = null; actionPagar = null"
                >
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openShow(actionPagar); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Ver detalhes</span>
                    </button>
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openEdit(actionPagar); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Editar conta</span>
                    </button>
                    <form :action="actionPagar ? `{{ url('contas-pagar') }}/${actionPagar.id}/marcar-pago` : '#'" method="post" class="contents" x-show="actionPagar && actionPagar.status !== 'Pago'">
                        @csrf
                        <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openRowId = null">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Marcar como pago</span>
                        </button>
                    </form>
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-red-50 hover:text-red-700" @click="openDelete(actionPagar); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-red-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Excluir conta</span>
                    </button>
                </div>
            </template>

            @include('contas-pagar.modals.create')
            @include('contas-pagar.modals.edit')
            @include('contas-pagar.modals.show')
            @include('contas-pagar.modals.delete')
        </x-ui.page>
    </div>
</x-app-layout>
