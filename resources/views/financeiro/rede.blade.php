<x-app-layout>
    <div class="p-6 lg:p-8">
        <x-ui.page>
            <div class="mb-6">
                <h1 class="text-xl font-semibold text-neutral-950">Financeiro da rede</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Agregados dos comerciantes vinculados a si. Não inclui saldo global da plataforma nem carteiras de outros revendedores.
                </p>
            </div>

            <x-ui.metrics-grid :columns="3">
                <x-ui.panel>
                    <p class="text-sm font-medium text-slate-700">Comerciantes na rede</p>
                    <p class="mt-2 text-2xl font-semibold">{{ $comerciantesCount }}</p>
                </x-ui.panel>
                <x-ui.panel>
                    <p class="text-sm font-medium text-slate-700">Cobranças (total registos)</p>
                    <p class="mt-2 text-2xl font-semibold">{{ number_format($cobrancasCount, 0, ',', '.') }}</p>
                </x-ui.panel>
                <x-ui.panel>
                    <p class="text-sm font-medium text-slate-700">Volume pago agregado (resumo)</p>
                    <p class="mt-2 text-2xl font-semibold">R$ {{ number_format($faturamentoPagoAgregado, 2, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-slate-500">Soma das cobranças com estado «Pago» da sua rede.</p>
                </x-ui.panel>
            </x-ui.metrics-grid>
        </x-ui.page>
    </div>
</x-app-layout>
