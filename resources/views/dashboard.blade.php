<x-app-layout>
    <div
        x-data="{
            search: '',
            statusFilter: '',
            filterRow(status, cliente, id) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = (id || '').toLowerCase().replace('#', '');
                const qId = q.replace('#', '');
                const matchSearch =
                    !q ||
                    cliente.toLowerCase().includes(q) ||
                    idPlain.includes(qId) ||
                    ('#' + idPlain).includes(q);
                const matchStatus = !this.statusFilter || status === this.statusFilter;
                return matchSearch && matchStatus;
            },
        }"
        class="p-6 lg:p-8"
    >
        <x-ui.page>
            @if (session('status') === 'documentation-submitted')
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    Documentação enviada para análise. Já pode utilizar o painel normalmente.
                </div>
            @endif

            <x-ui.metrics-grid>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3v18h18M7 14l4-4 3 3 5-6"/></svg>
                        </span>
                        <p class="text-sm font-medium">Faturamento do mês</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($faturamentoMes, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Total emitido este mês</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.761 0-5 1.343-5 3s2.239 3 5 3 5 1.343 5 3-2.239 3-5 3m0-15V3m0 18v-3"/></svg>
                        </span>
                        <p class="text-sm font-medium">Total recebido</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($recebidoMes, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs app-text-brand">Liquidados no mês corrente</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M10.29 3.86l-8 14A1 1 0 003.16 19h17.68a1 1 0 00.87-1.5l-8-14a1 1 0 00-1.74 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Inadimplentes</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $inadimplentes }}</p>
                    <p class="mt-2 text-xs text-slate-500">Cobranças vencidas não pagas</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16M4 12h10M4 17h16"/></svg>
                        </span>
                        <p class="text-sm font-medium">Receita acumulada</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($receitaAcumulada, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Total pago no ano {{ now()->year }}</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            @if (! empty($dashboardClientExtras['kpis']))
                <x-ui.metrics-grid class="mt-6">
                    @foreach ($dashboardClientExtras['kpis'] as $kpi)
                        @php
                            $tone = $kpi['tone'] ?? 'brand';
                            $iconClass = match ($tone) {
                                'red' => 'bg-red-100 text-red-700',
                                'emerald' => 'bg-emerald-100 text-emerald-800',
                                'amber' => 'bg-amber-100 text-amber-900',
                                default => 'app-bg-brand-soft app-text-brand',
                            };
                        @endphp
                        <x-ui.panel>
                            <div class="flex items-center gap-2 text-slate-700">
                                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg {{ $iconClass }}">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </span>
                                <p class="text-sm font-medium">{{ $kpi['title'] ?? '—' }}</p>
                            </div>
                            <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $kpi['value'] ?? '—' }}</p>
                            <p class="mt-2 text-xs text-slate-500">{{ $kpi['hint'] ?? '' }}</p>
                        </x-ui.panel>
                    @endforeach
                </x-ui.metrics-grid>
            @endif

            <x-ui.charts-grid>
                <x-ui.chart-panel>
                    <x-slot name="heading">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 2 2 5-5M5 5v14h14"/></svg>
                        </span>
                        <h3 class="text-sm font-semibold">Gráfico de receita mensal</h3>
                    </x-slot>
                    <canvas id="chart-revenue-monthly" class="max-h-full w-full"></canvas>
                </x-ui.chart-panel>

                <x-ui.chart-panel>
                    <x-slot name="heading">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 19V9m7 10V5m7 14v-7"/></svg>
                        </span>
                        <h3 class="text-sm font-semibold">Gráfico de inadimplência mensal</h3>
                    </x-slot>
                    <canvas id="chart-delinquency-monthly" class="max-h-full w-full"></canvas>
                </x-ui.chart-panel>

                <x-ui.chart-panel>
                    <x-slot name="heading">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                        </span>
                        <h3 class="text-sm font-semibold">Formas de pagamento (mês)</h3>
                    </x-slot>
                    <canvas id="chart-payment-methods" class="max-h-full w-full"></canvas>
                </x-ui.chart-panel>

                <x-ui.chart-panel>
                    <x-slot name="heading">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 2 2 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                        </span>
                        <h3 class="text-sm font-semibold">Entradas e saídas (últimos 7 dias)</h3>
                    </x-slot>
                    <canvas id="chart-cashflow-week" class="max-h-full w-full"></canvas>
                </x-ui.chart-panel>
            </x-ui.charts-grid>

            @if (! empty($dashboardClientExtras['chartNewClients6m']))
                <x-ui.charts-grid class="mt-6">
                    <x-ui.chart-panel>
                        <x-slot name="heading">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                            </span>
                            <h3 class="text-sm font-semibold">Novos clientes (6 meses)</h3>
                        </x-slot>
                        <canvas id="chart-dashboard-extra-1" class="max-h-full w-full"></canvas>
                    </x-ui.chart-panel>
                    <x-ui.chart-panel>
                        <x-slot name="heading">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/></svg>
                            </span>
                            <h3 class="text-sm font-semibold">Clientes ativos vs inadimplentes</h3>
                        </x-slot>
                        <canvas id="chart-dashboard-extra-2" class="max-h-full w-full"></canvas>
                    </x-ui.chart-panel>
                </x-ui.charts-grid>
                <script type="application/json" id="dashboard-extra-charts-payload">@json([
                    'newClients6m' => $dashboardClientExtras['chartNewClients6m'],
                    'clientsStatus' => $dashboardClientExtras['chartClientsStatus'],
                ])</script>
            @endif

            @isset($chartDataStandard)
                <script type="application/json" id="dashboard-charts-payload">@json($chartDataStandard)</script>
            @endisset

            <x-ui.table-panel>
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V9m-8-4h6m0 0v6m0-6L10 14"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Últimas cobranças</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input
                                type="search"
                                x-model="search"
                                placeholder="Buscar por cliente ou ID…"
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
                    </div>
                </x-slot>

                    <table class="min-w-full divide-y divide-brand-soft">
                        <thead class="app-thead-brand">
                            <tr>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Cliente</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Categoria</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950" title="Data de emissão">Emissão</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950" title="Data de vencimento">Vencimento</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950" title="Forma de pagamento">Pagamento</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-brand-soft bg-white text-sm">
                            @forelse ($ultimasCobrancas as $ch)
                                <tr x-show="filterRow(@js($ch->status), @js($ch->client->name ?? ''), @js('#' . $ch->id))" class="app-tr-hover-brand transition">
                                    <td class="px-4 py-3 text-slate-700">#{{ $ch->id }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $ch->client->name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $ch->category ?? 'Geral' }}</td>
                                    <td class="px-4 py-3 text-slate-700">R$ {{ number_format($ch->amount, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3">
                                        @if($ch->status === 'Pago')
                                            <span class="app-brand-badge">Pago</span>
                                        @elseif($ch->status === 'Pendente')
                                            <span class="app-brand-badge app-brand-badge-ring">Pendente</span>
                                        @else
                                            <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-800">Vencido</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">{{ $ch->issued_at->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $ch->due_date->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $ch->payment_method ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">Nenhuma cobrança recente.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
            </x-ui.table-panel>

        </x-ui.page>
    </div>
</x-app-layout>
