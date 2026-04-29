<x-app-layout>
    <div class="p-6 lg:p-8" x-data="{ search: '' }">
        <x-ui.page>
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Aprovação de saques</h1>
                    <p class="text-sm text-slate-500">Autorização de pedidos de saque para processamento financeiro.</p>
                </div>
                <a href="{{ route('financeiro.plataforma') }}" class="btn-outline-brand-glow rounded-xl px-4 py-2 text-sm font-semibold">Voltar ao painel</a>
            </div>

            @if (session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('success') }}</div>
            @endif
            @if (session('warning'))
                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">{{ session('warning') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">{{ session('error') }}</div>
            @endif

            <x-ui.metrics-grid>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Pedidos pendentes</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $saques->count() }}</p>
                    <p class="mt-2 text-xs text-slate-500">Aguardando autorização manual</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.table-panel class="mt-8">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Fila de aprovação</h3>
                    </div>
                    <div class="relative min-w-0 flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="search" x-model="search" placeholder="Buscar por beneficiário ou ID…" class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 app-input-focus focus:outline-none" />
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-brand-soft">
                    <thead class="app-thead-brand">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Beneficiário</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Prazo Mínimo</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Risco</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-soft bg-white text-sm">
                        @forelse ($saques as $s)
                            <tr x-show="!search || @js($s->user->name ?? '').toLowerCase().includes(search.toLowerCase()) || String(@js($s->id)).includes(search)" class="app-tr-hover-brand transition">
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $s->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-col">
                                        <span class="font-bold text-slate-900">{{ $s->user->name ?? '—' }}</span>
                                        <span class="text-[10px] text-slate-400 uppercase font-semibold">ID: {{ $s->user_id }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-900">R$ {{ number_format((float) $s->valor, 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $s->liquidar_em ? $s->liquidar_em->format('d/m/Y H:i') : '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $s->risk_score > 50 ? 'bg-red-100 text-red-800' : 'bg-slate-100 text-slate-800' }}">
                                        {{ $s->risk_score }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <form method="POST" action="{{ route('financeiro.saques.aprovar', $s) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 transition-colors shadow-sm">Aprovar</button>
                                        </form>
                                        <form method="POST" action="{{ route('financeiro.saques.recusar', $s) }}" class="flex items-center gap-1">
                                            @csrf
                                            <input type="text" name="motivo" placeholder="Motivo" class="w-32 rounded-lg border border-slate-200 px-2 py-1.5 text-xs focus:ring-1 focus:ring-red-500 outline-none" />
                                            <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-800 hover:bg-red-100 transition-colors">Recusar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-slate-500">Nenhum pedido pendente de aprovação.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-ui.table-panel>

            @if ($saques->hasPages())
                <div class="mt-4">{{ $saques->links() }}</div>
            @endif
        </x-ui.page>
    </div>
</x-app-layout>
