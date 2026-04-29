<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            search: '',
            filterRow(nome, id, doc, email) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                return (
                    !q ||
                    (nome || '').toLowerCase().includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q) ||
                    (doc || '').toLowerCase().includes(q) ||
                    (email || '').toLowerCase().includes(q)
                );
            },
        }"
    >
        <x-ui.page>
            <x-ui.metrics-grid>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Total de clientes</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($totalClientes, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Cadastros no painel Unnicapay</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Clientes ativos</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($clientesAtivos, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs app-text-brand">{{ $pctAtivosSobreTotal }}% do total · sem cobrança em atraso</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Clientes inadimplentes</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($clientesInadimplentes, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $pctInadSobreTotal }}% do total · cobrança vencida ou atrasada</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Novos clientes no mês</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($novosClientesMes, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Cadastros em {{ now()->format('m/Y') }}</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.table-panel scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Histórico por clientes</h3>
                    </div>
                    <div class="relative min-w-0 flex-1 sm:flex-[2]">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input
                            type="search"
                            x-model="search"
                            placeholder="Buscar por nome, ID, CPF ou e-mail…"
                            class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 app-input-focus focus:outline-none"
                        />
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-blue-100">
                    <thead class="bg-blue-50/90">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Nome</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">CPF/CNPJ</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">E-mail</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Cobranças</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Total pago</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Em aberto</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Última fatura</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Venc. aberto (max)</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Cadastro</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white text-sm">
                        @forelse ($clients as $cliente)
                            @php
                                $inad = (bool) ($cliente->is_inadimplente ?? $cliente->getAttribute('is_inadimplente'));
                                $pendenteCadastro = $cliente->portal_user_id !== null
                                    && $cliente->portalUser !== null
                                    && $cliente->portalUser->mustSubmitMerchantDocumentation();
                                $statusLista = $inad ? 'Inadimplente' : ($pendenteCadastro ? 'Pendente' : 'Ativo');
                                $ultima = $cliente->ultima_fatura_em;
                                $ultimaFmt = $ultima ? \Illuminate\Support\Carbon::parse($ultima)->format('d/m/Y') : '—';
                                $maxVenc = $cliente->maior_vencimento_aberto;
                                $maxVencFmt = $maxVenc ? \Illuminate\Support\Carbon::parse($maxVenc)->format('d/m/Y') : '—';
                            @endphp
                            <tr
                                class="transition hover:bg-blue-50/50"
                                x-show="filterRow(@js($cliente->name), @js((string) $cliente->id), @js($cliente->document ?? ''), @js($cliente->email ?? ''))"
                            >
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $cliente->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $cliente->name }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $cliente->document ?: '—' }}</td>
                                <td class="max-w-[10rem] truncate px-4 py-3 text-slate-700" title="{{ $cliente->email }}">{{ $cliente->email ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-slate-700">{{ number_format((int) ($cliente->charges_count ?? 0), 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-slate-700">R$ {{ number_format((float) ($cliente->total_pago ?? 0), 2, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-slate-700">R$ {{ number_format((float) ($cliente->total_em_aberto ?? 0), 2, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $ultimaFmt }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $maxVencFmt }}</td>
                                <td class="px-4 py-3">
                                    @if ($inad)
                                        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-800">Inadimplente</span>
                                    @elseif ($pendenteCadastro)
                                        <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-900">Pendente</span>
                                    @else
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800">Ativo</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $cliente->created_at->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-4 py-8 text-center text-sm text-slate-500">Nenhum cliente cadastrado.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($clients->hasPages())
                    <x-slot name="footer">
                        {{ $clients->links() }}
                    </x-slot>
                @endif
            </x-ui.table-panel>
        </x-ui.page>
    </div>
</x-app-layout>
