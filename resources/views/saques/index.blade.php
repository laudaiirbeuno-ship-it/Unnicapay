<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            saqueModal: @json(($errors->any() || (string) request()->query('abrir', '') === 'saque') ? 'create' : null),
            formSaque: {
                id: null,
                solicitado_em: '',
                valor: '',
                destino: '',
                clientbase_ref: '',
                status: '',
                status_label: '',
                concluido_em: '',
            },
            search: '',
            statusFilter: '',
            filterSaque(statusLabel, id, pixStr, valorStr) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                const matchSearch =
                    !q ||
                    (pixStr || '').toLowerCase().includes(q) ||
                    idPlain.includes(q.replace('#', '')) ||
                    ('#' + idPadded).includes(q) ||
                    (valorStr || '').toLowerCase().includes(q);
                const matchStatus = !this.statusFilter || statusLabel === this.statusFilter;
                return matchSearch && matchStatus;
            },
            openCreate() { this.saqueModal = 'create'; },
            openShow(s) {
                this.formSaque = s;
                this.saqueModal = 'show';
            },
        }"
        @keydown.escape.window="saqueModal = null"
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

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                    <p class="font-medium">Corrija os campos e tente novamente.</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-ui.metrics-grid :columns="4">
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Sacado no mês</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $sacadoMes, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Saques concluídos no mês corrente</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Saldo disponível na carteira</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $saldoDisponivel, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Valor disponível para saque após liquidação na infraestrutura central (ledger interno).</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-900">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Saldo pendente</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $saldoPendente, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Valores em liquidação ou aguardando confirmação (quando aplicável).</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-200 text-slate-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Saldo bloqueado</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format((float) $saldoBloqueado, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Valores retidos (ex.: análise de saque ou contestações).</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.table-panel class="mt-4" scroll-class="min-h-[24rem]">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-1a2 2 0 00-2-2H9a2 2 0 00-2 2v1z"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Histórico de saques</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="search" x-model="search" placeholder="Buscar por ID, valor ou chave PIX…" class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 app-input-focus focus:outline-none" />
                        </div>
                        <select x-model="statusFilter" class="min-h-[2.5rem] w-full min-w-0 flex-1 rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-8 text-sm text-slate-800 app-input-focus focus:outline-none sm:min-w-[12rem] sm:flex-1">
                            <option value="">Status</option>
                            <option value="Solicitado">Solicitado</option>
                            <option value="Processando">Processando</option>
                            <option value="Concluído">Concluído</option>
                            <option value="Recusado">Recusado</option>
                        </select>
                        <button type="button" class="btn-brand-glow inline-flex min-h-[3rem] shrink-0 items-center justify-center gap-2 rounded-xl px-6 text-base font-semibold sm:min-w-[11rem]" @click="openCreate()">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Solicitar saque
                        </button>
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-blue-100">
                    <thead class="bg-blue-50/90">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Solicitado em</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor</th>
                            <th class="min-w-[12rem] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Chave PIX</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Concluído em</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white text-sm">
                        @forelse ($saques as $s)
                            @php
                                $vf = number_format((float) $s->valor, 2, ',', '.');
                                $vs = 'r$ ' . $vf;
                                $st = \App\Models\Saque::statusLabel($s->status);
                                $payload = [
                                    'id' => $s->id,
                                    'solicitado_em' => $s->solicitado_em->format('Y-m-d\TH:i'),
                                    'valor' => (string) $s->valor,
                                    'destino' => $s->destino,
                                    'clientbase_ref' => $s->clientbase_transfer_ref ?? '',
                                    'status' => $s->status,
                                    'status_label' => $st,
                                    'concluido_em' => $s->concluido_em ? $s->concluido_em->format('Y-m-d\TH:i') : '',
                                ];
                            @endphp
                            <tr class="transition hover:bg-blue-50/50" x-cloak x-show="filterSaque(@js($st), @js((string) $s->id), @js($s->destino), @js($vs))">
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $s->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $s->solicitado_em->format('d/m/Y H:i') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">R$ {{ $vf }}</td>
                                <td class="max-w-[14rem] px-4 py-3 text-slate-700">
                                    @if ($s->bankAccount)
                                        <span class="mb-0.5 block text-xs text-slate-500">Banco {{ $s->bankAccount->bank_code }}</span>
                                    @endif
                                    <span class="block truncate font-mono text-xs" title="{{ $s->destino }}">{{ \Illuminate\Support\Str::limit((string) $s->destino, 36) }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($s->status === \App\Models\Saque::STATUS_CONCLUIDO)
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-900">Concluído</span>
                                    @elseif ($s->status === \App\Models\Saque::STATUS_RECUSADO)
                                        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-900">Recusado</span>
                                    @elseif ($s->status === \App\Models\Saque::STATUS_PROCESSANDO)
                                        <span class="app-brand-badge">Processando</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-900">Solicitado</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $s->concluido_em ? $s->concluido_em->format('d/m/Y H:i') : '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg app-icon-action-btn" @click="openShow(@js($payload))" aria-label="Detalhes">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">Nenhum saque registrado.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($saques->hasPages())
                    <x-slot name="footer">{{ $saques->links() }}</x-slot>
                @endif
            </x-ui.table-panel>

            <x-modal-frame open-when="saqueModal === 'create'" close-with="saqueModal = null" max-class="max-w-lg">
                <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
                    <div>
                        <h4 class="text-lg font-semibold text-blue-950">Solicitar saque</h4>
                        <p class="text-xs text-slate-500">O valor é enviado para a chave PIX da conta que escolher abaixo (cadastrada em Perfil → Contas bancárias).</p>
                    </div>
                    <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="saqueModal = null" aria-label="Fechar">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('saques.store') }}" class="px-6 py-5">
                    @csrf
                    @if ($withdrawalApiEnabled && ! $clientbaseCustomerSynced)
                        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-950" role="status">
                            O envio automático de saques está ativo, mas o seu perfil ainda não está associado ao sistema de pagamentos. O pedido só será aceite após essa associação.
                        </div>
                    @endif
                    @if ($pixBankAccounts->isEmpty())
                        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-950" role="status">
                            Cadastre uma conta bancária com <strong class="font-medium">chave PIX</strong> em
                            <a href="{{ route('profile.edit', ['tab' => 'contas-bancarias']) }}" class="font-medium text-amber-900 underline">Perfil → Contas bancárias</a>
                            para solicitar saque.
                        </div>
                    @endif
                    <div class="space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600" for="sq-conta">Conta com PIX <span class="text-red-600">*</span></label>
                            <select
                                id="sq-conta"
                                name="bank_account_id"
                                required
                                @disabled($pixBankAccounts->isEmpty())
                                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none @error('bank_account_id') border-red-400 @enderror disabled:cursor-not-allowed disabled:bg-slate-100"
                            >
                                <option value="" @selected(! old('bank_account_id')) disabled>Selecione…</option>
                                @foreach ($pixBankAccounts as $acc)
                                    <option value="{{ $acc->id }}" @selected((string) old('bank_account_id') === (string) $acc->id)>
                                        Banco {{ $acc->bank_code }} — PIX: {{ \Illuminate\Support\Str::limit((string) $acc->pix_key, 40) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('bank_account_id')
                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600" for="sq-valor">Valor (R$) <span class="text-red-600">*</span></label>
                            <p class="mb-1 text-xs text-slate-500">Máximo disponível: R$ {{ number_format((float) $saldoDisponivel, 2, ',', '.') }}</p>
                            <input
                                id="sq-valor"
                                name="valor"
                                type="number"
                                step="0.01"
                                min="1"
                                @if ((float) $saldoDisponivel > 0)
                                    max="{{ number_format((float) $saldoDisponivel, 2, '.', '') }}"
                                @endif
                                value="{{ old('valor') }}"
                                required
                                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none @error('valor') border-red-400 @enderror"
                            />
                            @error('valor')
                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600" for="sq-idem">Idempotência (opcional)</label>
                            <input
                                id="sq-idem"
                                name="client_request_id"
                                type="text"
                                maxlength="64"
                                value="{{ old('client_request_id') }}"
                                placeholder="Evita duplicar o mesmo pedido (ex.: UUID)"
                                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none @error('client_request_id') border-red-400 @enderror"
                            />
                            @error('client_request_id')
                                <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
                        <button type="button" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50" @click="saqueModal = null">Cancelar</button>
                        <button type="submit" class="btn-brand-glow rounded-xl px-5 py-2.5 text-sm font-semibold" @disabled($pixBankAccounts->isEmpty())>Enviar solicitação</button>
                    </div>
                </form>
            </x-modal-frame>

            <x-modal-frame open-when="saqueModal === 'show'" close-with="saqueModal = null" max-class="max-w-lg">
                <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
                    <div>
                        <h4 class="text-lg font-semibold text-blue-950">Detalhes do saque</h4>
                        <p class="text-xs text-slate-500" x-text="'#' + String(formSaque.id || '').padStart(4, '0')"></p>
                    </div>
                    <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="saqueModal = null" aria-label="Fechar">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="space-y-3 px-6 py-5 text-sm text-slate-700">
                    <p><span class="font-medium text-slate-900">Solicitado em:</span> <span x-text="formSaque.solicitado_em ? new Date(formSaque.solicitado_em).toLocaleString('pt-BR') : '—'"></span></p>
                    <p><span class="font-medium text-slate-900">Valor:</span> <span x-text="formSaque.valor ? ('R$ ' + Number(formSaque.valor).toLocaleString('pt-BR', { minimumFractionDigits: 2 })) : '—'"></span></p>
                    <p><span class="font-medium text-slate-900">Chave PIX:</span> <span class="whitespace-pre-wrap font-mono text-xs" x-text="formSaque.destino || '—'"></span></p>
                    <p x-show="formSaque.clientbase_ref"><span class="font-medium text-slate-900">Referência da transferência:</span> <span class="break-all" x-text="formSaque.clientbase_ref"></span></p>
                    <p><span class="font-medium text-slate-900">Status:</span> <span x-text="formSaque.status_label || '—'"></span></p>
                    <p><span class="font-medium text-slate-900">Concluído em:</span> <span x-text="formSaque.concluido_em ? new Date(formSaque.concluido_em).toLocaleString('pt-BR') : '—'"></span></p>
                </div>
                <div class="flex justify-end border-t border-slate-200/90 bg-slate-50/90 px-6 py-4">
                    <button type="button" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50" @click="saqueModal = null">Fechar</button>
                </div>
            </x-modal-frame>
        </x-ui.page>
    </div>
</x-app-layout>
