@php
    $fmtBrl = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
    $inicioMes = now()->startOfMonth()->toDateString();
    $notasMes = collect($notas)->filter(fn ($n) => ($n['emitida_em'] ?? '') >= $inicioMes);
    $totalMes = $notasMes->sum('valor');
    $autorizadas = collect($notas)->where('situacao', 'Autorizada')->count();
@endphp

<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            search: '',
            filterRow(tomador, numero, chave) {
                const q = (this.search || '').toLowerCase().trim();
                if (!q) return true;
                return (
                    (tomador || '').toLowerCase().includes(q) ||
                    String(numero || '').includes(q.replace(/\D/g, '')) ||
                    (chave || '').toLowerCase().includes(q.replace(/\s/g, ''))
                );
            },
        }"
    >
        <x-ui.page>
            <x-ui.metrics-grid>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Emitidas no mês</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $notasMes->count() }}</p>
                    <p class="mt-2 text-xs text-slate-500">De {{ now()->startOfMonth()->format('d/m/Y') }} a {{ now()->format('d/m/Y') }}</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Valor no mês</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $fmtBrl((float) $totalMes) }}</p>
                    <p class="mt-2 text-xs text-slate-500">Soma das notas do período</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Autorizadas (lista)</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $autorizadas }}</p>
                    <p class="mt-2 text-xs text-slate-500">De {{ count($notas) }} notas exibidas</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Integração</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">—</p>
                    <p class="mt-2 text-xs app-text-brand">Emissor fiscal em breve</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.table-panel>
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Notas emitidas</h3>
                    </div>
                    <div class="relative min-w-0 w-full flex-1 sm:max-w-md">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input
                            type="search"
                            x-model="search"
                            placeholder="Buscar por tomador, número ou chave…"
                            class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 app-input-focus focus:outline-none"
                        />
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-brand-soft">
                    <thead class="app-thead-brand">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Nº / Série</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Modelo</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Emissão</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Tomador</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Situação</th>
                            <th class="min-w-[8rem] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Chave de acesso</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-soft bg-white text-sm">
                        @foreach ($notas as $n)
                            <tr
                                x-show='filterRow({{ \Illuminate\Support\Js::from($n['tomador']) }}, {{ \Illuminate\Support\Js::from($n['numero']) }}, {{ \Illuminate\Support\Js::from($n['chave']) }})'
                                class="app-tr-hover-brand transition"
                            >
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">{{ $n['numero'] }} / {{ $n['serie'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $n['modelo'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ \Illuminate\Support\Carbon::parse($n['emitida_em'])->format('d/m/Y') }}</td>
                                <td class="max-w-[14rem] truncate px-4 py-3 text-slate-700" title="{{ $n['tomador'] }}">{{ $n['tomador'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $fmtBrl((float) $n['valor']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($n['situacao'] === 'Autorizada')
                                        <span class="app-brand-badge">{{ $n['situacao'] }}</span>
                                    @elseif ($n['situacao'] === 'Cancelada')
                                        <span class="rounded-full bg-slate-200/90 px-2 py-1 text-xs font-medium text-slate-800">{{ $n['situacao'] }}</span>
                                    @elseif ($n['situacao'] === 'Denegada')
                                        <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-900">{{ $n['situacao'] }}</span>
                                    @else
                                        <span class="app-brand-badge app-brand-badge-ring">{{ $n['situacao'] }}</span>
                                    @endif
                                </td>
                                <td class="max-w-[12rem] px-4 py-3 font-mono text-xs text-slate-600" title="{{ $n['chave'] }}">
                                    {{ \Illuminate\Support\Str::limit($n['chave'], 24, '…') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-ui.table-panel>
        </x-ui.page>
    </div>
</x-app-layout>
