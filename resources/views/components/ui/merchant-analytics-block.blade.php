@props([
    'pageKey' => 'page',
    'extraKpis' => [],
    'chartPayload' => null,
])

@if (count($extraKpis))
    <x-ui.metrics-grid {{ $attributes->merge(['class' => 'mt-6']) }}>
        @foreach ($extraKpis as $kpi)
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
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg {{ $iconClass }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </span>
                    <p class="text-sm font-medium">{{ $kpi['title'] ?? '—' }}</p>
                </div>
                <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $kpi['value'] ?? '—' }}</p>
                <p class="mt-2 text-xs text-slate-500">{{ $kpi['hint'] ?? '' }}</p>
            </x-ui.panel>
        @endforeach
    </x-ui.metrics-grid>
@endif

@if ($chartPayload)
    <script type="application/json" id="merchant-standard-charts-json" data-page-key="{{ $pageKey }}">@json($chartPayload)</script>
    <x-ui.charts-grid class="mt-6">
        <x-ui.chart-panel>
            <x-slot name="heading">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 2 2 5-5M5 5v14h14"/></svg>
                </span>
                <h3 class="text-sm font-semibold">Receita mensal (últimos 12 meses)</h3>
            </x-slot>
            <canvas id="chart-pg-{{ $pageKey }}-1" class="max-h-full w-full"></canvas>
        </x-ui.chart-panel>
        <x-ui.chart-panel>
            <x-slot name="heading">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 19V9m7 10V5m7 14v-7"/></svg>
                </span>
                <h3 class="text-sm font-semibold">Inadimplência por mês de vencimento</h3>
            </x-slot>
            <canvas id="chart-pg-{{ $pageKey }}-2" class="max-h-full w-full"></canvas>
        </x-ui.chart-panel>
        <x-ui.chart-panel>
            <x-slot name="heading">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                </span>
                <h3 class="text-sm font-semibold">Formas de pagamento (12 meses)</h3>
            </x-slot>
            <canvas id="chart-pg-{{ $pageKey }}-3" class="max-h-full w-full"></canvas>
        </x-ui.chart-panel>
        <x-ui.chart-panel>
            <x-slot name="heading">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 2 2 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                </span>
                <h3 class="text-sm font-semibold">Entradas e saídas (7 dias)</h3>
            </x-slot>
            <canvas id="chart-pg-{{ $pageKey }}-4" class="max-h-full w-full"></canvas>
        </x-ui.chart-panel>
    </x-ui.charts-grid>
@endif
