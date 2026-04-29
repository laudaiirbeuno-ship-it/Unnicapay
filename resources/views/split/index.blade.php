<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            search: '',
            statusFilter: '',
            filter(status, source, id, valor) {
                const q = (this.search || '').toLowerCase().trim();
                const matchSearch = !q || (source || '').toLowerCase().includes(q) || String(id).includes(q) || String(valor).includes(q);
                const matchStatus = !this.statusFilter || status === this.statusFilter;
                return matchSearch && matchStatus;
            }
        }"
    >
        <x-ui.page>
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-slate-800">Métricas de Split</h2>
                <p class="text-sm text-slate-500">Acompanhe o faturamento e evolução dos seus ganhos via split.</p>
            </div>

            <x-ui.metrics-grid>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Total ganho</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) ($splitDashboard['total'] ?? 0), 2, ',', '.') }}</p>
                    <p class="text-xs text-slate-500 mt-1">Acumulado histórico</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Ganhos hoje</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) ($splitDashboard['today'] ?? 0), 2, ',', '.') }}</p>
                    <p class="text-xs text-slate-500 mt-1">Processado hoje</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Últimos 7 dias</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) ($splitDashboard['last7'] ?? 0), 2, ',', '.') }}</p>
                    <p class="text-xs text-slate-500 mt-1">Semanas anteriores</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Mês atual</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) ($splitDashboard['month'] ?? 0), 2, ',', '.') }}</p>
                    <p class="text-xs text-slate-500 mt-1">Total do mês corrente</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            @if (! empty($splitDashboard) && ! empty($splitDashboard['chart']))
                <div class="mt-8">
                    <x-ui.chart-panel>
                        <x-slot name="heading">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 2 2 5-5M5 5v14h14"/></svg>
                                </span>
                                <h3 class="text-sm font-semibold">Evolução do split (últimos 30 dias)</h3>
                            </div>
                        </x-slot>
                        <div class="h-[300px] w-full">
                            <canvas
                                id="chart-split-evolution"
                                class="max-h-full w-full"
                                data-split-chart="@json($splitDashboard['chart'])"
                            ></canvas>
                        </div>
                    </x-ui.chart-panel>
                </div>
            @endif

            <x-ui.table-panel class="mt-8">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Detalhamento de Splits</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <input type="search" x-model="search" placeholder="Buscar por origem ou ID..." class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none" />
                        </div>
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-brand-soft">
                    <thead class="app-thead-brand">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Origem (Comerciante)</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor Split</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Porcentagem</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Data</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Liberação</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-soft bg-white text-sm">
                        @php
                            $splits = \App\Models\PaymentSplit::query()
                                ->where('user_id', auth()->id())
                                ->with('sourceUser:id,name')
                                ->orderByDesc('created_at')
                                ->paginate(15);
                        @endphp
                        @forelse ($splits as $s)
                            <tr class="app-tr-hover-brand transition" x-show="filter('paid', @js($s->sourceUser->name ?? ''), @js($s->id), @js($s->amount))">
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $s->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $s->sourceUser->name ?? 'Sistema' }}</td>
                                <td class="px-4 py-3 font-bold text-slate-900">R$ {{ number_format($s->amount, 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ number_format($s->percentage, 2, ',', '.') }}%</td>
                                <td class="px-4 py-3 text-slate-700">{{ $s->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $s->released_to_available_at ? $s->released_to_available_at->format('d/m/Y') : 'Pendente' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Nenhum split registrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($splits->hasPages())
                    <x-slot name="footer">{{ $splits->links() }}</x-slot>
                @endif
            </x-ui.table-panel>
        </x-ui.page>
    </div>

    @if (! empty($splitDashboard) && ! empty($splitDashboard['chart']))
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('chart-split-evolution');
            if (!ctx) return;

            const data = JSON.parse(ctx.getAttribute('data-split-chart'));
            
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.map(d => {
                        const date = new Date(d.date + 'T12:00:00');
                        return date.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
                    }),
                    datasets: [{
                        label: 'Ganhos via Split (R$)',
                        data: data.map(d => d.total),
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 4,
                        pointBackgroundColor: '#10b981'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'R$ ' + value.toLocaleString('pt-BR');
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>
    @endpush
    @endif
</x-app-layout>
