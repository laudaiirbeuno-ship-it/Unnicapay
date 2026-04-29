<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            search: '',
            statusFilter: '',
            filterCliente(status, nome, id, doc, email, endereco) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                const matchSearch =
                    !q ||
                    (nome || '').toLowerCase().includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q) ||
                    (doc || '').toLowerCase().includes(q) ||
                    (email || '').toLowerCase().includes(q) ||
                    (endereco || '').toLowerCase().includes(q);
                const matchStatus = !this.statusFilter || status === this.statusFilter;
                return matchSearch && matchStatus;
            },
        }"
        @keydown.escape.window=""
    >
        <x-ui.page>
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    {{ session('success') }}
                </div>
            @endif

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

            <x-ui.merchant-analytics-block
                page-key="clientes-lista"
                :extra-kpis="$extraKpis"
                :chart-payload="$chartDataStandard"
            />

            <x-ui.table-panel scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Lista de clientes</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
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
                        <select
                            x-model="statusFilter"
                            class="min-h-[2.5rem] w-full min-w-0 flex-1 rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-8 text-sm text-slate-800 app-input-focus focus:outline-none sm:min-w-[12rem] sm:flex-1"
                        >
                            <option value="">Todos os status</option>
                            <option value="Pendente">Pendente</option>
                            <option value="Ativo">Ativo</option>
                            <option value="Inadimplente">Inadimplente</option>
                        </select>
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-blue-100">
                    <thead class="bg-blue-50/90">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Nome</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">CPF/CNPJ</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">WhatsApp</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">E-mail</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Grupo</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950" title="Data de cadastro">Cadastro</th>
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
                                $enderecoBusca = collect([
                                    $cliente->street,
                                    $cliente->number,
                                    $cliente->complement,
                                    $cliente->neighborhood,
                                    $cliente->city,
                                    $cliente->state,
                                    $cliente->zip_code,
                                ])->filter(fn ($v) => $v !== null && $v !== '')->implode(' ');
                            @endphp
                            <tr
                                class="transition hover:bg-blue-50/50"
                                x-show="filterCliente(@js($statusLista), @js($cliente->name), @js((string) $cliente->id), @js($cliente->document ?? ''), @js($cliente->email ?? ''), @js($enderecoBusca))"
                            >
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $cliente->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $cliente->name }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $cliente->document ?: '—' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $cliente->phone ?: '—' }}</td>
                                <td class="max-w-[12rem] truncate px-4 py-3 text-slate-700" title="{{ $cliente->email }}">{{ $cliente->email ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                    @if ($cliente->portalUser?->role)
                                        <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-medium text-slate-800">{{ $cliente->portalUser->role->label() }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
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
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">Nenhum cliente cadastrado.</td>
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
