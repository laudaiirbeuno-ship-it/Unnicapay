<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            assinaturaModal: null,
            openRowId: null,
            actionAssinatura: null,
            menuTop: 0,
            menuLeft: 0,
            search: '',
            statusFilter: '',
            formAssinatura: {
                id: null,
                client_id: '',
                plano_id: '',
                plano_nome: '',
                plan: 'mensal',
                amount: '',
                next_charge_date: '',
                status: 'ativa',
                recurrence_frequency: '',
                total_cycles: '12',
                due_day: '',
                clientbase_recurrence_uuid: '',
                    invoice_url: '',
            },
            filterAssinatura(statusLabel, nome, id, planLabel, valorBusca, planoNome) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                const matchSearch =
                    !q ||
                    (nome || '').toLowerCase().includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q) ||
                    (planLabel || '').toLowerCase().includes(q) ||
                    (planoNome || '').toLowerCase().includes(q) ||
                    (valorBusca || '').toLowerCase().includes(q);
                const matchStatus = !this.statusFilter || statusLabel === this.statusFilter;
                return matchSearch && matchStatus;
            },
            normalizeAssinatura(s) {
                if (!s) {
                    return { id: null, client_id: '', client_name: '', plano_id: '', plano_nome: '', plan: 'mensal', amount: '', next_charge_date: '', status: 'ativa', recurrence_frequency: '', total_cycles: '12', due_day: '', clientbase_recurrence_uuid: '', invoice_url: '' };
                }
                return {
                    id: s.id,
                    client_id: String(s.client_id),
                    client_name: s.client_name || '',
                    plano_id: s.plano_id != null && s.plano_id !== '' ? String(s.plano_id) : '',
                    plano_nome: s.plano_nome || '',
                    plan: s.plan,
                    amount: String(s.amount),
                    next_charge_date: s.next_charge_date,
                    status: s.status,
                    recurrence_frequency: s.recurrence_frequency || '',
                    total_cycles: s.total_cycles != null && s.total_cycles !== '' ? String(s.total_cycles) : '12',
                    due_day: s.due_day != null && s.due_day !== '' ? String(s.due_day) : '',
                    clientbase_recurrence_uuid: s.clientbase_recurrence_uuid || '',
                    invoice_url: s.invoice_url || '',
                };
            },
            toggleRowActions(id, $event, sub) {
                if (this.openRowId === id) {
                    this.openRowId = null;
                    this.actionAssinatura = null;
                    return;
                }
                this.openRowId = id;
                this.actionAssinatura = sub;
                const el = $event.currentTarget;
                const r = el.getBoundingClientRect();
                const w = 208;
                this.menuTop = r.bottom + 4;
                this.menuLeft = Math.min(window.innerWidth - w - 8, Math.max(8, r.right - w));
            },
            openCreate() {
                this.assinaturaModal = 'create';
                this.openRowId = null;
            },
            openShow(s) {
                this.formAssinatura = this.normalizeAssinatura(s);
                this.assinaturaModal = 'show';
                this.openRowId = null;
            },
            openEdit(s) {
                this.formAssinatura = this.normalizeAssinatura(s);
                this.assinaturaModal = 'edit';
                this.openRowId = null;
            },
            openDelete(s) {
                this.formAssinatura = this.normalizeAssinatura(s);
                this.assinaturaModal = 'delete';
                this.openRowId = null;
            },
        }"
        @keydown.escape.window="assinaturaModal = null; openRowId = null"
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
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </span>
                        <p class="text-sm font-medium">Total de assinaturas</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($totalAssinaturas, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Assinaturas no painel Unnicapay</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Assinaturas ativas</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($assinaturasAtivas, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs app-text-brand">{{ $pctAtivasSobreTotal }}% do total · cobrança recorrente ativa</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </span>
                        <p class="text-sm font-medium">Assinaturas canceladas</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($assinaturasCanceladas, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $pctCanceladasSobreTotal }}% do total · encerradas pelo cliente ou painel</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Receita recorrente (MRR)</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($mrr, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Estimativa mensal normalizada (produtos ativos)</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.table-panel scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Lista de assinaturas</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input
                                type="search"
                                x-model="search"
                                placeholder="Buscar por cliente, ID, produto ou valor…"
                                class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 app-input-focus focus:outline-none"
                            />
                        </div>
                        <select
                            x-model="statusFilter"
                            class="min-h-[2.5rem] w-full min-w-0 flex-1 rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-8 text-sm text-slate-800 app-input-focus focus:outline-none sm:min-w-[12rem] sm:flex-1"
                        >
                            <option value="">Todos os status</option>
                            <option value="Ativa">Ativa</option>
                            <option value="Pausada">Pausada</option>
                            <option value="Cancelada">Cancelada</option>
                        </select>
                        @if ($planosAtivos->isEmpty())
                            <button
                                type="button"
                                disabled
                                title="Cadastre um produto ativo em Produtos antes de criar uma assinatura."
                                class="inline-flex min-h-[3rem] shrink-0 cursor-not-allowed items-center justify-center gap-2 rounded-xl border-0 bg-slate-300 px-6 text-base font-semibold text-slate-600 shadow-none sm:min-w-[11rem]"
                            >
                                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                Criar assinatura
                            </button>
                        @else
                            <button
                                type="button"
                                class="btn-brand-glow inline-flex min-h-[3rem] shrink-0 items-center justify-center gap-2 rounded-xl px-6 text-base font-semibold sm:min-w-[11rem]"
                                @click="openCreate()"
                            >
                                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                Criar assinatura
                            </button>
                        @endif
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-blue-100">
                    <thead class="bg-blue-50/90">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Cliente</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Plano</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Próxima cobrança</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950" title="Frequência na API (Recurrences)">Freq. API</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Ciclos</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Cobrança atual</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Fatura do mês</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950" title="Data de criação">Data de criação</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white text-sm">
                        @forelse ($assinaturas as $a)
                            @php
                                $planLabelPeriodicidade = \App\Models\Subscription::planLabel($a->plan);
                                $planoNome = $a->plano->nome ?? $planLabelPeriodicidade;
                                $valorFmt = number_format((float) $a->amount, 2, ',', '.');
                                $valorBusca = 'r$ ' . $valorFmt . ' ' . str_replace(['.', ','], ['', '.'], $valorFmt);
                                $statusLabel = match ($a->status) {
                                    \App\Models\Subscription::STATUS_ATIVA => 'Ativa',
                                    \App\Models\Subscription::STATUS_PAUSADA => 'Pausada',
                                    default => 'Cancelada',
                                };
                                $billingStatus = $a->billingStatusLabel();
                                $freqApi = $a->recurrence_frequency ?: \App\Models\Subscription::clientBaseFrequencyFromPlan($a->plan);
                                $payloadAssinatura = [
                                    'id' => $a->id,
                                    'client_id' => $a->client_id,
                                    'client_name' => $a->client->name ?? '',
                                    'plano_id' => $a->plano_id,
                                    'plano_nome' => $a->plano->nome ?? '',
                                    'plan' => $a->plan,
                                    'amount' => (string) $a->amount,
                                    'next_charge_date' => $a->next_charge_date->format('Y-m-d'),
                                    'status' => $a->status,
                                    'billing_status' => $billingStatus,
                                    'recurrence_frequency' => $freqApi,
                                    'total_cycles' => $a->total_cycles,
                                    'due_day' => $a->due_day,
                                    'clientbase_recurrence_uuid' => $a->clientbase_recurrence_uuid ?? '',
                                    'invoice_url' => $a->recurringInvoiceUrl(),
                                ];
                            @endphp
                            <tr
                                class="transition hover:bg-blue-50/50"
                                x-cloak
                                x-show="filterAssinatura(@js($statusLabel), @js($a->client->name ?? ''), @js((string) $a->id), @js($planLabelPeriodicidade), @js($valorBusca), @js($a->plano?->nome ?? ''))"
                            >
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $a->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $a->client->name ?? '—' }}</td>
                                <td class="max-w-[14rem] truncate px-4 py-3 text-slate-700" title="{{ $planoNome }}">{{ $planoNome }}</td>
                                <td class="px-4 py-3 text-slate-700">R$ {{ $valorFmt }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $a->next_charge_date->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700" title="{{ \App\Models\Subscription::recurrenceFrequencyLabel($freqApi) }}">{{ $freqApi }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $a->cycleProgressLabel() }}</td>
                                <td class="px-4 py-3">
                                    @if ($billingStatus === 'Em dia')
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800">Em dia</span>
                                    @elseif ($billingStatus === 'Vence hoje')
                                        <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-900">Vence hoje</span>
                                    @elseif ($billingStatus === 'Atrasada')
                                        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-800">Atrasada</span>
                                    @elseif ($billingStatus === 'Pausada')
                                        <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-900">Pausada</span>
                                    @elseif ($billingStatus === 'Cancelada')
                                        <span class="rounded-full bg-slate-200 px-2 py-1 text-xs font-medium text-slate-800">Cancelada</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">{{ $billingStatus }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($a->recurringInvoiceUrl())
                                        <a href="{{ $a->recurringInvoiceUrl() }}" target="_blank" class="inline-flex items-center rounded-lg px-2 py-1 text-xs font-semibold app-brand-muted hover:bg-blue-50 hover:text-blue-700">
                                            Abrir fatura
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($a->status === \App\Models\Subscription::STATUS_ATIVA)
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800">Ativa</span>
                                    @elseif ($a->status === \App\Models\Subscription::STATUS_PAUSADA)
                                        <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-900">Pausada</span>
                                    @else
                                        <span class="rounded-full bg-slate-200 px-2 py-1 text-xs font-medium text-slate-800">Cancelada</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $a->created_at->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition app-icon-action-btn"
                                        @click.stop="toggleRowActions('s{{ $a->id }}', $event, @js($payloadAssinatura))"
                                        aria-label="Ações da assinatura"
                                        :aria-expanded="openRowId === 's{{ $a->id }}'"
                                    >
                                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="px-4 py-8 text-center text-sm text-slate-500">Nenhuma assinatura cadastrada.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($assinaturas->hasPages())
                    <x-slot name="footer">
                        {{ $assinaturas->links() }}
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
                    @click.outside="openRowId = null; actionAssinatura = null"
                >
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openShow(actionAssinatura); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Ver detalhes</span>
                    </button>
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openEdit(actionAssinatura); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Editar assinatura</span>
                    </button>
                    <div x-show="actionAssinatura && actionAssinatura.status === 'ativa'" x-cloak class="contents">
                        <form :action="`{{ url('/assinaturas') }}/${actionAssinatura.id}/pausar`" method="post" class="contents">
                            @csrf
                            <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-amber-50 hover:text-amber-800" @click="openRowId = null">
                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-amber-700" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Pausar</span>
                            </button>
                        </form>
                    </div>
                    <div x-show="actionAssinatura && actionAssinatura.status !== 'cancelada'" x-cloak class="contents">
                        <form :action="`{{ url('/assinaturas') }}/${actionAssinatura.id}/cancelar`" method="post" class="contents">
                            @csrf
                            <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-slate-100 hover:text-slate-900" @click="openRowId = null">
                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-slate-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>Cancelar assinatura</span>
                            </button>
                        </form>
                    </div>
                    <div x-show="actionAssinatura && actionAssinatura.status === 'pausada'" x-cloak class="contents">
                        <form :action="`{{ url('/assinaturas') }}/${actionAssinatura.id}/reativar`" method="post" class="contents">
                            @csrf
                            <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-800" @click="openRowId = null">
                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-emerald-700" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                <span>Reativar</span>
                            </button>
                        </form>
                    </div>
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-red-50 hover:text-red-700" @click="openDelete(actionAssinatura); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-red-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Excluir assinatura</span>
                    </button>
                </div>
            </template>

            @include('assinaturas.modals.create')
            @include('assinaturas.modals.edit')
            @include('assinaturas.modals.show')
            @include('assinaturas.modals.delete')
        </x-ui.page>
    </div>
</x-app-layout>
