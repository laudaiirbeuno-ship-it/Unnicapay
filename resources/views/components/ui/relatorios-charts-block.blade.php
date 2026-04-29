@props(['chartPayload' => null])

@if ($chartPayload)
    <script type="application/json" id="relatorios-charts-json">@json($chartPayload)</script>
    <x-ui.charts-grid class="mt-6">
        <x-ui.chart-panel>
            <x-slot name="heading">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 19V9m7 10V5m7 14v-7"/></svg>
                </span>
                <h3 class="text-sm font-semibold">Relatórios gerados por mês</h3>
            </x-slot>
            <canvas id="rel-chart-1" class="max-h-full w-full"></canvas>
        </x-ui.chart-panel>
        <x-ui.chart-panel>
            <x-slot name="heading">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 2 2 5-5M5 5v14h14"/></svg>
                </span>
                <h3 class="text-sm font-semibold">Receita consolidada nos relatórios (6 meses)</h3>
            </x-slot>
            <canvas id="rel-chart-2" class="max-h-full w-full"></canvas>
        </x-ui.chart-panel>
        <x-ui.chart-panel>
            <x-slot name="heading">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/></svg>
                </span>
                <h3 class="text-sm font-semibold">Relatórios por tipo</h3>
            </x-slot>
            <canvas id="rel-chart-3" class="max-h-full w-full"></canvas>
        </x-ui.chart-panel>
        <x-ui.chart-panel>
            <x-slot name="heading">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6z"/></svg>
                </span>
                <h3 class="text-sm font-semibold">Relatórios por escopo</h3>
            </x-slot>
            <canvas id="rel-chart-4" class="max-h-full w-full"></canvas>
        </x-ui.chart-panel>
        <x-ui.chart-panel>
            <x-slot name="heading">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </span>
                <h3 class="text-sm font-semibold">Cobranças analisadas (soma por mês)</h3>
            </x-slot>
            <canvas id="rel-chart-5" class="max-h-full w-full"></canvas>
        </x-ui.chart-panel>
        <x-ui.chart-panel>
            <x-slot name="heading">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <h3 class="text-sm font-semibold">Valor em aberto (soma por mês)</h3>
            </x-slot>
            <canvas id="rel-chart-6" class="max-h-full w-full"></canvas>
        </x-ui.chart-panel>
    </x-ui.charts-grid>
@endif
