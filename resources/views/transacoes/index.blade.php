<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            tranModal: null,
            formTran: {
                id: null,
                ocorrido_em: '',
                tipo: '',
                tipo_label: '',
                categoria: '',
                categoria_label: '',
                descricao: '',
                valor: '',
                status: '',
                status_label: '',
                saque_status_label: '',
                clientbase_payment_uuid: '',
            },
            search: '',
            tipoFilter: '',
            statusFilter: '',
            filterTran(tipoLabel, statusLabel, id, descricao, catLabel, valorStr) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                const matchSearch =
                    !q ||
                    (descricao || '').toLowerCase().includes(q) ||
                    (catLabel || '').toLowerCase().includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q) ||
                    (valorStr || '').toLowerCase().includes(q);
                const matchTipo = !this.tipoFilter || tipoLabel === this.tipoFilter;
                const matchStatus = !this.statusFilter || statusLabel === this.statusFilter;
                return matchSearch && matchTipo && matchStatus;
            },
            openShow(t) {
                this.formTran = t;
                this.tranModal = 'show';
            },
        }"
        @keydown.escape.window="tranModal = null"
    >
        <x-ui.page>
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <x-ui.metrics-grid>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        </span>
                        <p class="text-sm font-medium">Entradas (mês)</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $entradasMes, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Transações concluídas no mês corrente</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                        </span>
                        <p class="text-sm font-medium">Saídas (mês)</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $saidasMes, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Concluídas no período</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Líquido (mês)</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $liquidoMes, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Entradas − saídas (concluídas)</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-900">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Pendentes</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($pendentes, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Em aberto em todo o histórico</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.merchant-analytics-block
                page-key="transacoes"
                :extra-kpis="$extraKpis"
                :chart-payload="$chartDataStandard"
            />

            <x-ui.table-panel scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Transações</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="search" x-model="search" placeholder="Buscar por descrição, categoria, ID ou valor…" class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 app-input-focus focus:outline-none" />
                        </div>
                        <select x-model="tipoFilter" class="min-h-[2.5rem] w-full min-w-0 flex-1 rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-8 text-sm text-slate-800 app-input-focus focus:outline-none sm:min-w-[10rem] sm:flex-1">
                            <option value="">Tipo</option>
                            <option value="Entrada">Entrada</option>
                            <option value="Saída">Saída</option>
                        </select>
                        <select x-model="statusFilter" class="min-h-[2.5rem] w-full min-w-0 flex-1 rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-8 text-sm text-slate-800 app-input-focus focus:outline-none sm:min-w-[10rem] sm:flex-1">
                            <option value="">Status</option>
                            <option value="Pendente">Pendente</option>
                            <option value="Concluída">Concluída</option>
                            <option value="Cancelada">Cancelada</option>
                            <option value="Falhou">Falhou</option>
                        </select>
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-blue-100">
                    <thead class="bg-blue-50/90">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Data e hora</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Tipo</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Categoria</th>
                            <th class="min-w-[10rem] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Descrição</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white text-sm">
                        @forelse ($transacoes as $t)
                            @php
                                $valorFmt = number_format((float) $t->valor, 2, ',', '.');
                                $valorStr = 'r$ ' . $valorFmt;
                                $sinal = $t->tipo === \App\Models\Transacao::TIPO_ENTRADA ? '+' : '−';
                                $tipoL = \App\Models\Transacao::tipoLabel($t->tipo);
                                $catL = \App\Models\Transacao::categoriaLabel($t->categoria);
                                $stL = \App\Models\Transacao::statusLabel($t->status);
                                $payload = [
                                    'id' => $t->id,
                                    'ocorrido_em' => $t->ocorrido_em->format('Y-m-d\TH:i'),
                                    'tipo' => $t->tipo,
                                    'tipo_label' => $tipoL,
                                    'categoria' => $t->categoria,
                                    'categoria_label' => $catL,
                                    'descricao' => $t->descricao,
                                    'valor' => (string) $t->valor,
                                    'status' => $t->status,
                                    'status_label' => $stL,
                                    'saque_status_label' => $t->saque ? \App\Models\Saque::statusLabel($t->saque->status) : '',
                                    'clientbase_payment_uuid' => filled($t->charge?->clientbase_payment_uuid) ? (string) $t->charge->clientbase_payment_uuid : '',
                                ];
                            @endphp
                            <tr class="transition hover:bg-blue-50/50" x-cloak x-show="filterTran(@js($tipoL), @js($stL), @js((string) $t->id), @js($t->descricao), @js($catL), @js($valorStr))">
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $t->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $t->ocorrido_em->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    @if ($t->tipo === \App\Models\Transacao::TIPO_ENTRADA)
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-900">Entrada</span>
                                    @else
                                        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-900">Saída</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $catL }}</td>
                                <td class="max-w-xs truncate px-4 py-3 text-slate-700" title="{{ $t->descricao }}">{{ $t->descricao }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-medium {{ $t->tipo === \App\Models\Transacao::TIPO_ENTRADA ? 'text-emerald-800' : 'text-red-800' }}">
                                    {{ $sinal }} R$ {{ $valorFmt }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($t->status === \App\Models\Transacao::STATUS_CONCLUIDA)
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-900">Concluída</span>
                                    @elseif ($t->status === \App\Models\Transacao::STATUS_PENDENTE)
                                        <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-900">Pendente</span>
                                    @elseif ($t->status === \App\Models\Transacao::STATUS_CANCELADA)
                                        <span class="rounded-full bg-slate-200 px-2 py-1 text-xs font-medium text-slate-800">Cancelada</span>
                                    @else
                                        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-900">Falhou</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg app-icon-action-btn" @click="openShow(@js($payload))" aria-label="Detalhes">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">Nenhuma transação registrada.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($transacoes->hasPages())
                    <x-slot name="footer">{{ $transacoes->links() }}</x-slot>
                @endif
            </x-ui.table-panel>

            <x-modal-frame open-when="tranModal === 'show'" close-with="tranModal = null" max-class="max-w-lg">
                <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
                    <div>
                        <h4 class="text-lg font-semibold text-blue-950">Detalhes da transação</h4>
                        <p class="text-xs text-slate-500" x-text="'#' + String(formTran.id || '').padStart(4, '0')"></p>
                    </div>
                    <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="tranModal = null" aria-label="Fechar">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="space-y-3 px-6 py-5 text-sm text-slate-700">
                    <p><span class="font-medium text-slate-900">Data e hora:</span> <span x-text="formTran.ocorrido_em ? new Date(formTran.ocorrido_em).toLocaleString('pt-BR') : '—'"></span></p>
                    <p><span class="font-medium text-slate-900">Tipo:</span> <span x-text="formTran.tipo_label || '—'"></span></p>
                    <p><span class="font-medium text-slate-900">Categoria:</span> <span x-text="formTran.categoria_label || '—'"></span></p>
                    <p><span class="font-medium text-slate-900">Descrição:</span> <span x-text="formTran.descricao || '—'"></span></p>
                    <p><span class="font-medium text-slate-900">Valor:</span> <span x-text="formTran.valor ? ('R$ ' + Number(formTran.valor).toLocaleString('pt-BR', { minimumFractionDigits: 2 })) : '—'"></span></p>
                    <p><span class="font-medium text-slate-900">Status:</span> <span x-text="formTran.status_label || '—'"></span></p>
                    <p x-show="formTran.saque_status_label" x-cloak><span class="font-medium text-slate-900">Saque associado:</span> <span x-text="formTran.saque_status_label"></span></p>
                    <p x-show="formTran.clientbase_payment_uuid" x-cloak class="break-all"><span class="font-medium text-slate-900">Referência do pagamento:</span> <span x-text="formTran.clientbase_payment_uuid"></span></p>
                </div>
                <div class="flex justify-end border-t border-slate-200/90 bg-slate-50/90 px-6 py-4">
                    <button type="button" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50" @click="tranModal = null">Fechar</button>
                </div>
            </x-modal-frame>
        </x-ui.page>
    </div>
</x-app-layout>
