<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            search: '',
            negativarModal: false,
            negCliente: null,
            formNeg: { client_id: '', contract_reference: '', debt_amount: '', debt_description: '' },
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
            openNegativar(c) {
                this.negCliente = c;
                this.formNeg.client_id = String(c.id);
                this.formNeg.contract_reference = c.contract_suggestion || ('REF-' + String(c.id).padStart(4, '0'));
                this.formNeg.debt_amount = c.valor_fmt ?? '';
                this.formNeg.debt_description = '';
                this.negativarModal = true;
            },
        }"
        @keydown.escape.window="negativarModal = false"
    >
        <x-ui.page>
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('warning'))
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
                    {{ session('warning') }}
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
                page-key="clientes-negativar"
                :extra-kpis="$extraKpis"
                :chart-payload="$chartDataStandard"
            />

            <p class="rounded-xl border border-slate-200/90 bg-slate-50/80 px-4 py-3 text-xs text-slate-600">
                Nesta lista: <strong class="text-slate-800">{{ number_format($clientsElegiveis, 0, ',', '.') }}</strong> cliente(s) com fatura elegível,
                <strong class="text-slate-800">{{ number_format($faturasElegiveis, 0, ',', '.') }}</strong> fatura(s) em atraso (&gt;15 dias),
                total <strong class="text-slate-800">R$ {{ number_format($valorTotalElegivel, 2, ',', '.') }}</strong>.
                Pedidos Serasa registados no mês: <strong class="text-slate-800">{{ number_format($pedidosNegativacaoMes, 0, ',', '.') }}</strong>.
            </p>

            <x-ui.table-panel scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18.364 5.636M12 9v2m0 4h.01"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Negativar clientes</h3>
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

                <p class="mb-3 px-1 text-xs text-slate-500">Critério: cobrança <strong class="text-slate-700">pendente ou vencida</strong> com vencimento anterior a <strong class="text-slate-700">{{ \Illuminate\Support\Carbon::parse($cutoffDate)->format('d/m/Y') }}</strong> (mais de 15 dias em atraso).</p>

                <table class="min-w-full divide-y divide-blue-100">
                    <thead class="bg-blue-50/90">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Nome</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">CPF/CNPJ</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">E-mail</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Faturas</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor em atraso</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Venc. mais antigo</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white text-sm">
                        @forelse ($clients as $cliente)
                            @php
                                $v = (float) ($cliente->valor_atrasado_15d ?? 0);
                                $valorFmt = number_format($v, 2, '.', '');
                                $valorDisplay = number_format($v, 2, ',', '.');
                                $ant = $cliente->data_vencimento_mais_antiga;
                                $antFmt = $ant ? \Illuminate\Support\Carbon::parse($ant)->format('d/m/Y') : '—';
                                $fCount = (int) ($cliente->faturas_atrasadas_15d ?? 0);
                            @endphp
                            <tr
                                class="transition hover:bg-blue-50/50"
                                x-show="filterRow(@js($cliente->name), @js((string) $cliente->id), @js($cliente->document ?? ''), @js($cliente->email ?? ''))"
                            >
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $cliente->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $cliente->name }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $cliente->document ?: '—' }}</td>
                                <td class="max-w-[10rem] truncate px-4 py-3 text-slate-700" title="{{ $cliente->email }}">{{ $cliente->email ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-slate-700">{{ number_format($fCount, 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-slate-800">R$ {{ $valorDisplay }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $antFmt }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        class="btn-brand-glow inline-flex min-h-[2.25rem] items-center justify-center gap-1.5 rounded-lg px-4 text-xs font-semibold"
                                        @click="openNegativar({ id: {{ (int) $cliente->id }}, name: @js($cliente->name), document: @js($cliente->document ?? ''), contract_suggestion: @js('REF-'.str_pad((string) $cliente->id, 4, '0', STR_PAD_LEFT)), valor_fmt: @js($valorFmt) })"
                                    >
                                        Negativar
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">Nenhum cliente com fatura em atraso há mais de 15 dias.</td>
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

        <x-modal-frame open-when="negativarModal" close-with="negativarModal = false" max-class="max-w-lg">
            <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
                <div class="flex items-center gap-3">
                    <span class="app-modal-icon-tile h-11 w-11">
                        <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18.364 5.636M12 9v2m0 4h.01"/></svg>
                    </span>
                    <div>
                        <h4 class="text-lg font-semibold text-blue-950">Negativar</h4>
                        <p class="text-xs text-slate-500" x-show="negCliente">Dados para envio à Serasa — <span x-text="negCliente?.name"></span></p>
                    </div>
                </div>
                <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700" @click="negativarModal = false" aria-label="Fechar">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('clientes.negativar.store') }}" class="max-h-[min(80vh,640px)] overflow-y-auto px-6 py-5">
                @csrf
                <input type="hidden" name="client_id" x-bind:value="formNeg.client_id" />
                <div class="space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="neg-contract">Referência do contrato / fatura <span class="text-red-600">*</span></label>
                        <input id="neg-contract" name="contract_reference" type="text" required x-model="formNeg.contract_reference" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" placeholder="Ex.: contrato 2025-001 / fatura #0123" />
                        @error('contract_reference')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="neg-amount">Valor da dívida (R$) <span class="text-red-600">*</span></label>
                        <input id="neg-amount" name="debt_amount" type="text" inputmode="decimal" required x-model="formNeg.debt_amount" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                        @error('debt_amount')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="neg-desc">Descrição / motivo (Serasa)</label>
                        <textarea id="neg-desc" name="debt_description" rows="4" x-model="formNeg.debt_description" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" placeholder="Resumo da dívida, produto/serviço, observações legais…"></textarea>
                        @error('debt_description')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <p class="rounded-lg border border-amber-200 bg-amber-50/80 px-3 py-2 text-xs text-amber-950">Este registo grava o pedido no sistema. O envio oficial à Serasa segue o canal e contrato que a sua empresa tiver com o bureau.</p>
                </div>
                <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
                    <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="negativarModal = false">Cancelar</button>
                    <button type="submit" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold">Confirmar negativação</button>
                </div>
            </form>
        </x-modal-frame>
    </div>
</x-app-layout>
