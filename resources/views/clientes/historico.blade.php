<x-app-layout>
    <div class="p-6 lg:p-8">
        <x-ui.page>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Cliente</p>
                    <h1 class="text-xl font-semibold tracking-tight text-blue-950">{{ $cliente->name }}</h1>
                    <p class="mt-1 text-sm text-slate-600">Histórico de cobranças</p>
                </div>
                <a href="{{ route('clientes.index') }}" class="btn-outline-brand-glow gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold shadow-sm">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Voltar para clientes
                </a>
            </div>

            <x-ui.table-panel scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex min-w-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </span>
                        <h3 class="text-sm font-semibold">Cobranças registradas</h3>
                    </div>
                    <div class="flex w-full flex-1 flex-wrap justify-end gap-2 sm:w-auto">
                        <a href="{{ route('cobrancas.create', ['cliente' => $cliente->id]) }}" class="btn-brand-glow inline-flex min-h-[2.5rem] items-center justify-center gap-2 rounded-lg px-4 text-sm font-semibold">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Nova cobrança
                        </a>
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-brand-soft">
                    <thead class="app-thead-brand">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Categoria</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Emissão</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Vencimento</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Pagamento</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-soft bg-white text-sm">
                        @forelse ($charges as $charge)
                            <tr class="app-tr-hover-brand transition">
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $charge->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 text-slate-700">R$ {{ number_format((float) $charge->amount, 2, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    @if ($charge->status === \App\Models\Charge::STATUS_PAGO)
                                        <span class="app-brand-badge">Pago</span>
                                    @elseif ($charge->status === \App\Models\Charge::STATUS_PENDENTE)
                                        <span class="app-brand-badge app-brand-badge-ring">Pendente</span>
                                    @else
                                        <span class="rounded-full bg-blue-200/80 px-2 py-1 text-xs font-medium text-blue-900">Vencido</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $charge->category ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $charge->issued_at->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $charge->due_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $charge->payment_method ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">Nenhuma cobrança para este cliente.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($charges->hasPages())
                    <x-slot name="footer">
                        {{ $charges->links() }}
                    </x-slot>
                @endif
            </x-ui.table-panel>
        </x-ui.page>
    </div>
</x-app-layout>
