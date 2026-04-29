<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            offerClientBase: @json($offerClientBase),
            cobrancaModal: null,
            openRowId: null,
            actionCobranca: null,
            menuTop: 0,
            menuLeft: 0,
            search: '',
            statusFilter: '',
            formCobranca: {
                id: null,
                client_id: '',
                client_name: '',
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
                clientbase_payment_uuid: '',
                is_delinquent: false,
                is_remote: true,
                fine_percent: '',
                interest_percent_month: '',
                on_time_discount_percent: '',
                serasa_negativation_enabled: false,
                serasa_negativation_after_days: '15',
            },
            filterCobranca(statusLabel, nome, id, valorBusca, formaPg, parcela) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                const matchSearch =
                    !q ||
                    (nome || '').toLowerCase().includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q) ||
                    (valorBusca || '').toLowerCase().includes(q) ||
                    (formaPg || '').toLowerCase().includes(q) ||
                    (parcela || '').toLowerCase().includes(q);
                const matchStatus = !this.statusFilter || statusLabel === this.statusFilter;
                return matchSearch && matchStatus;
            },
            normalizeCobranca(c) {
                if (!c) {
                    return { id: null, client_id: '', client_name: '', amount: '', status: 'Pendente', category: '', issued_at: '', due_date: '', paid_at: '', payment_method: 'PIX', charge_kind: 'unica', recurrence_frequency: 'monthly', recurrence_total_cycles: '12', clientbase_checkout_url: '', clientbase_payment_uuid: '', is_delinquent: false, is_remote: true, fine_percent: '', interest_percent_month: '', on_time_discount_percent: '', serasa_negativation_enabled: false, serasa_negativation_after_days: '15' };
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
                    clientbase_payment_uuid: c.clientbase_payment_uuid || '',
                    is_delinquent: !!c.is_delinquent,
                    is_remote: true,
                    fine_percent: c.fine_percent != null && c.fine_percent !== '' ? String(c.fine_percent) : '',
                    interest_percent_month: c.interest_percent_month != null && c.interest_percent_month !== '' ? String(c.interest_percent_month) : '',
                    on_time_discount_percent: c.on_time_discount_percent != null && c.on_time_discount_percent !== '' ? String(c.on_time_discount_percent) : '',
                    serasa_negativation_enabled: !!(c.serasa_negativation_enabled),
                    serasa_negativation_after_days: c.serasa_negativation_after_days != null ? String(c.serasa_negativation_after_days) : '15',
                };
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
            openCreate() {
                this.cobrancaModal = 'create';
                this.openRowId = null;
            },
            openShow(c) {
                this.formCobranca = this.normalizeCobranca(c);
                this.cobrancaModal = 'show';
                this.openRowId = null;
            },
        }"
        @keydown.escape.window="cobrancaModal = null; openRowId = null"
    >
        <x-ui.page>
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold text-neutral-950">{{ $pageHeading }}</h1>
                    <p class="mt-1 text-sm text-slate-500">Gestão de cobranças remotas sincronizadas com a API.</p>
                </div>
            </div>

            @if (session('success'))
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('warning'))
                <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="alert">
                    {{ session('warning') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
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
                        <p class="text-sm font-medium">{{ $metricTotalLabel }}</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($totalCobrancas, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Volume total de registros no sistema</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">{{ $metricPaidLabel }}</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($cobrancasPagas, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs app-text-brand">{{ $pctPagasSobreTotal }}% do total · liquidadas</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">{{ $metricPendingLabel }}</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($cobrancasPendentes, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $pctPendentesSobreTotal }}% do total · em aberto</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </span>
                        <p class="text-sm font-medium">{{ $metricOverdueLabel }}</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($cobrancasVencidas, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $pctVencidasSobreTotal }}% do total · após vencimento</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            @if ($usingRemoteStatistics)
                <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-emerald-700">Total recebido</p>
                        <p class="mt-1 text-lg font-semibold text-emerald-900">R$ {{ number_format($totalRecebido, 2, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-700">Total a receber</p>
                        <p class="mt-1 text-lg font-semibold text-blue-900">R$ {{ number_format($totalAReceber, 2, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-amber-700">Sem pagamento</p>
                        <p class="mt-1 text-lg font-semibold text-amber-900">R$ {{ number_format($totalSemPagamento, 2, ',', '.') }}</p>
                    </div>
                </div>
            @endif

            <x-ui.table-panel scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">{{ $listTitle }}</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input
                                type="search"
                                x-model="search"
                                placeholder="Cliente, ID, parcela, valor ou forma de pagamento…"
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
                            class="btn-brand-glow inline-flex min-h-[3rem] shrink-0 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold sm:min-w-[11rem]"
                            @click="openCreate()"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            {{ $createButtonLabel }}
                        </button>
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-blue-100">
                    <thead class="bg-blue-50/90">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Cliente</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Parcela</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Forma de pagamento</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Vencimento</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Pagamento</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white text-sm">
                        @forelse ($cobrancas as $ch)
                            @php
                                $valorFmt = number_format((float) $ch->amount, 2, ',', '.');
                                $valorBusca = 'r$ ' . $valorFmt;
                                $forma = $ch->payment_method ?: '';
                                $rowKey = 'r' . md5((string) $ch->id);
                                $parcelaLabel = $ch->parcela_label ?? '';
                                $payloadCobranca = [
                                    'id' => $ch->id,
                                    'client_id' => $ch->client_id,
                                    'client_name' => $ch->client->name ?? '',
                                    'amount' => (string) $ch->amount,
                                    'status' => $ch->status,
                                    'category' => $ch->category ?? '',
                                    'issued_at' => $ch->issued_at->format('Y-m-d'),
                                    'due_date' => $ch->due_date->format('Y-m-d'),
                                    'paid_at' => $ch->paid_at ? $ch->paid_at->format('Y-m-d') : '',
                                    'payment_method' => $ch->payment_method ?? 'PIX',
                                    'charge_kind' => $ch->charge_kind ?? 'unica',
                                    'recurrence_frequency' => $ch->recurrence_frequency,
                                    'recurrence_total_cycles' => $ch->recurrence_total_cycles,
                                    'clientbase_checkout_url' => $ch->clientbase_checkout_url,
                                    'clientbase_payment_uuid' => $ch->clientbase_payment_uuid ?? '',
                                    'is_delinquent' => (bool) $ch->is_delinquent,
                                    'is_remote' => true,
                                    'fine_percent' => ($ch->fine_percent ?? '') !== '' && $ch->fine_percent !== null ? (string) $ch->fine_percent : '',
                                    'interest_percent_month' => ($ch->interest_percent_month ?? '') !== '' && ($ch->interest_percent_month ?? null) !== null ? (string) $ch->interest_percent_month : '',
                                    'on_time_discount_percent' => ($ch->on_time_discount_percent ?? '') !== '' && ($ch->on_time_discount_percent ?? null) !== null ? (string) $ch->on_time_discount_percent : '',
                                    'serasa_negativation_enabled' => (bool) ($ch->serasa_negativation_enabled ?? false),
                                    'serasa_negativation_after_days' => (string) ((int) ($ch->serasa_negativation_after_days ?? 15)),
                                ];
                            @endphp
                            <tr
                                class="transition hover:bg-blue-50/50"
                                x-show="filterCobranca(@js($ch->status), @js($ch->client->name ?? ''), @js((string) $ch->display_code), @js($valorBusca), @js($forma), @js($parcelaLabel))"
                            >
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ $ch->display_code }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $ch->client->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $parcelaLabel !== '' ? $parcelaLabel : '—' }}</td>
                                <td class="px-4 py-3 text-slate-700">R$ {{ $valorFmt }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $ch->payment_method ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($ch->status === \App\Models\Charge::STATUS_PAGO)
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800">Pago</span>
                                    @elseif ($ch->status === \App\Models\Charge::STATUS_PENDENTE)
                                        <span class="app-brand-badge">Pendente</span>
                                    @else
                                        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-800">Vencido</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $ch->due_date->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $ch->paid_at ? $ch->paid_at->format('d/m/Y') : '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition app-icon-action-btn"
                                        @click.stop="toggleRowActions(@js($rowKey), $event, @js($payloadCobranca))"
                                        aria-label="Ações da cobrança"
                                        :aria-expanded="openRowId === @js($rowKey)"
                                    >
                                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-sm text-slate-500">Nenhuma parcela nesta lista. Utilize o botão acima para criar um plano ou confira a integração na ClientBase.</td>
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

            <template x-teleport="body">
                <div
                    x-show="openRowId !== null"
                    x-cloak
                    x-transition
                    class="app-actions-menu fixed z-[200] w-52 min-w-[13rem] rounded-xl border border-blue-200/90 bg-white p-1 shadow-xl shadow-slate-900/10 ring-1 ring-blue-100/80"
                    :style="`top:${menuTop}px;left:${menuLeft}px`"
                    @click.outside="openRowId = null; actionCobranca = null"
                >
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openShow(actionCobranca); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Ver detalhes</span>
                    </button>
                </div>
            </template>

            @include('cobrancas.modals.show')
            @include('cobrancas.modals.create-parcelamento-carne')
        </x-ui.page>
    </div>
</x-app-layout>
