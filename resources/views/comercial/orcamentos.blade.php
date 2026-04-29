<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            modal: null,
            openRowId: null,
            actionItem: null,
            menuTop: 0,
            menuLeft: 0,
            search: '',
            statusFilter: '',
            form: { id: null, client_id: '', titulo: '', descricao: '', valor_total: '', validade: '', status: 'rascunho', client_name: '' },
            filterRow(status, titulo, id, cliente, valor) {
                const q = (this.search || '').toLowerCase().trim();
                const idPlain = String(id || '').toLowerCase();
                const idPadded = idPlain.padStart(4, '0');
                const matchSearch = !q || (titulo || '').toLowerCase().includes(q) || (cliente || '').toLowerCase().includes(q) || idPlain.includes(q.replace('#', '')) || ('#' + idPadded).includes(q) || (valor || '').toLowerCase().includes(q);
                const matchStatus = !this.statusFilter || status === this.statusFilter;
                return matchSearch && matchStatus;
            },
            normalize(item) {
                if (!item) return { id: null, client_id: '', titulo: '', descricao: '', valor_total: '', validade: '', status: 'rascunho', client_name: '' };
                return {
                    id: item.id,
                    client_id: item.client_id ? String(item.client_id) : '',
                    titulo: item.titulo ?? '',
                    descricao: item.descricao ?? '',
                    valor_total: String(item.valor_total ?? ''),
                    validade: item.validade ?? '',
                    status: item.status ?? 'rascunho',
                    client_name: item.client_name ?? '',
                };
            },
            openCreate() { this.form = this.normalize(null); this.modal = 'create'; this.openRowId = null; },
            openShow(item) { this.form = this.normalize(item); this.modal = 'show'; this.openRowId = null; },
            openEdit(item) { this.form = this.normalize(item); this.modal = 'edit'; this.openRowId = null; },
            openDelete(item) { this.form = this.normalize(item); this.modal = 'delete'; this.openRowId = null; },
            toggleRowActions(id, $event, row) {
                if (this.openRowId === id) { this.openRowId = null; this.actionItem = null; return; }
                this.openRowId = id;
                this.actionItem = row;
                const r = $event.currentTarget.getBoundingClientRect();
                const w = 208;
                this.menuTop = r.bottom + 4;
                this.menuLeft = Math.min(window.innerWidth - w - 8, Math.max(8, r.right - w));
            },
            statusLabel(s) { return s === 'rascunho' ? 'Rascunho' : s === 'enviado' ? 'Enviado' : s === 'aprovado' ? 'Aprovado' : s === 'rejeitado' ? 'Rejeitado' : s; },
            statusBadgeClass(s) {
                return s === 'aprovado' ? 'bg-emerald-100 text-emerald-800'
                    : s === 'enviado' ? 'bg-blue-100 text-blue-800'
                    : s === 'rejeitado' ? 'bg-red-100 text-red-800'
                    : 'bg-slate-100 text-slate-700';
            },
        }"
        @if ($errors->any())
            x-init="modal = '{{ old('orcamento_form', 'create') }}'"
        @endif
        @keydown.escape.window="modal = null; openRowId = null"
    >
        @if (session('success'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                <p class="font-medium">Corrija os campos abaixo e tente novamente.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-slate-500">Total de orçamentos</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format($totalOrcamentos, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-slate-500">Aprovados</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-700">{{ number_format($orcamentosAprovados, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-slate-500">Pendentes</p>
                <p class="mt-1 text-2xl font-semibold text-blue-700">{{ number_format($orcamentosPendentes, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-slate-500">Pipeline</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">R$ {{ number_format((float) $valorPipeline, 2, ',', '.') }}</p>
            </div>
        </div>

        <div class="mt-5 overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center">
                <h1 class="text-base font-semibold text-slate-900">Orçamentos</h1>
                <div class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row sm:items-center">
                    <input x-model="search" type="search" placeholder="Buscar por título, cliente ou ID..." class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    <select x-model="statusFilter" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none sm:max-w-[12rem]">
                        <option value="">Todos os status</option>
                        <option value="rascunho">Rascunho</option>
                        <option value="enviado">Enviado</option>
                        <option value="aprovado">Aprovado</option>
                        <option value="rejeitado">Rejeitado</option>
                    </select>
                    <button type="button" @click="openCreate()" class="rounded-xl bg-[var(--brand,#1d4ed8)] px-4 py-2 text-sm font-semibold text-white hover:brightness-110">
                        Novo orçamento
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-blue-100">
                    <thead class="bg-blue-50/90">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Título</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Cliente</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Validade</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white text-sm">
                        @forelse ($orcamentos as $orcamento)
                            @php
                                $row = [
                                    'id' => $orcamento->id,
                                    'client_id' => $orcamento->client_id,
                                    'client_name' => $orcamento->client?->name,
                                    'titulo' => $orcamento->titulo,
                                    'descricao' => $orcamento->descricao,
                                    'valor_total' => (string) $orcamento->valor_total,
                                    'validade' => $orcamento->validade?->format('Y-m-d'),
                                    'status' => $orcamento->status,
                                ];
                                $valorBusca = number_format((float) $orcamento->valor_total, 2, ',', '.');
                            @endphp
                            <tr x-show="filterRow(@js($orcamento->status), @js($orcamento->titulo), @js((string)$orcamento->id), @js($orcamento->client?->name ?? ''), @js($valorBusca))">
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $orcamento->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $orcamento->titulo }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $orcamento->client?->name ?: '—' }}</td>
                                <td class="px-4 py-3 text-slate-700">R$ {{ number_format((float) $orcamento->valor_total, 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $orcamento->validade?->format('d/m/Y') ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-1 text-xs font-medium" :class="statusBadgeClass(@js($orcamento->status))">{{ \App\Models\Orcamento::statusLabel($orcamento->status) }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg app-icon-action-btn"
                                        @click.stop="toggleRowActions('o{{ $orcamento->id }}', $event, @js($row))"
                                        :aria-expanded="openRowId === 'o{{ $orcamento->id }}'"
                                    >
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">Nenhum orçamento cadastrado.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orcamentos->hasPages())
                <div class="border-t border-slate-100 px-4 py-3">
                    {{ $orcamentos->links() }}
                </div>
            @endif
        </div>

        <template x-teleport="body">
            <div
                x-show="openRowId !== null"
                x-cloak
                x-transition
                class="app-actions-menu fixed z-[200] w-52 min-w-[13rem] rounded-xl border border-blue-200/90 bg-white p-1 shadow-xl shadow-slate-900/10 ring-1 ring-blue-100/80"
                :style="`top:${menuTop}px;left:${menuLeft}px`"
                @click.outside="openRowId = null; actionItem = null"
            >
                <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openShow(actionItem); openRowId = null">
                    <span>Ver detalhes</span>
                </button>
                <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openEdit(actionItem); openRowId = null">
                    <span>Editar orçamento</span>
                </button>
                <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-red-50 hover:text-red-700" @click="openDelete(actionItem); openRowId = null">
                    <span>Excluir orçamento</span>
                </button>
            </div>
        </template>

        <x-modal-frame open-when="modal === 'create'" close-with="modal = null" max-class="max-w-3xl">
            <div class="border-b border-slate-200 px-6 py-4">
                <h3 class="text-lg font-semibold text-slate-900">Novo orçamento</h3>
            </div>
            <form method="POST" action="{{ route('orcamentos.store') }}" class="space-y-4 px-6 py-5">
                @csrf
                <input type="hidden" name="orcamento_form" value="create">
                @include('comercial.partials.orcamento-fields', ['clientes' => $clientes, 'prefix' => 'create'])
                <div class="flex justify-end gap-3 border-t border-slate-200 pt-4">
                    <button type="button" class="rounded-xl border border-slate-200 px-5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50" @click="modal = null">Cancelar</button>
                    <button type="submit" class="rounded-xl bg-[var(--brand,#1d4ed8)] px-5 py-2 text-sm font-semibold text-white hover:brightness-110">Salvar orçamento</button>
                </div>
            </form>
        </x-modal-frame>

        <x-modal-frame open-when="modal === 'edit'" close-with="modal = null" max-class="max-w-3xl">
            <div class="border-b border-slate-200 px-6 py-4">
                <h3 class="text-lg font-semibold text-slate-900">Editar orçamento</h3>
            </div>
            <form method="POST" :action="form.id ? `{{ url('/orcamentos') }}/${form.id}` : '#'" class="space-y-4 px-6 py-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="orcamento_form" value="edit">
                @include('comercial.partials.orcamento-fields', ['clientes' => $clientes, 'prefix' => 'edit'])
                <div class="flex justify-end gap-3 border-t border-slate-200 pt-4">
                    <button type="button" class="rounded-xl border border-slate-200 px-5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50" @click="modal = null">Cancelar</button>
                    <button type="submit" class="rounded-xl bg-[var(--brand,#1d4ed8)] px-5 py-2 text-sm font-semibold text-white hover:brightness-110">Atualizar orçamento</button>
                </div>
            </form>
        </x-modal-frame>

        <x-modal-frame open-when="modal === 'show'" close-with="modal = null" max-class="max-w-2xl">
            <div class="border-b border-slate-200 px-6 py-4">
                <h3 class="text-lg font-semibold text-slate-900">Detalhes do orçamento</h3>
            </div>
            <div class="space-y-3 px-6 py-5 text-sm text-slate-700">
                <p><strong>ID:</strong> <span x-text="form.id ? '#' + String(form.id).padStart(4, '0') : '—'"></span></p>
                <p><strong>Título:</strong> <span x-text="form.titulo || '—'"></span></p>
                <p><strong>Cliente:</strong> <span x-text="form.client_name || '—'"></span></p>
                <p><strong>Valor:</strong> <span x-text="form.valor_total ? `R$ ${Number(form.valor_total).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2})}` : 'R$ 0,00'"></span></p>
                <p><strong>Validade:</strong> <span x-text="form.validade || '—'"></span></p>
                <p><strong>Status:</strong> <span x-text="statusLabel(form.status || 'rascunho')"></span></p>
                <p><strong>Descrição:</strong></p>
                <p class="rounded-lg bg-slate-50 px-3 py-2 text-slate-700" x-text="form.descricao || 'Sem descrição.'"></p>
            </div>
            <div class="flex justify-end border-t border-slate-200 px-6 py-4">
                <button type="button" class="rounded-xl border border-slate-200 px-5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50" @click="modal = null">Fechar</button>
            </div>
        </x-modal-frame>

        <x-modal-frame open-when="modal === 'delete'" close-with="modal = null" max-class="max-w-lg">
            <div class="border-b border-slate-200 px-6 py-4">
                <h3 class="text-lg font-semibold text-slate-900">Excluir orçamento</h3>
            </div>
            <div class="space-y-3 px-6 py-5 text-sm text-slate-700">
                <p>Tem certeza que deseja excluir o orçamento <strong x-text="form.titulo || 'selecionado'"></strong>?</p>
                <p class="text-xs text-slate-500">Esta ação não pode ser desfeita.</p>
            </div>
            <div class="flex justify-end gap-3 border-t border-slate-200 px-6 py-4">
                <button type="button" class="rounded-xl border border-slate-200 px-5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50" @click="modal = null">Cancelar</button>
                <form method="POST" :action="form.id ? `{{ url('/orcamentos') }}/${form.id}` : '#'" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl bg-red-600 px-5 py-2 text-sm font-semibold text-white hover:bg-red-700">Excluir</button>
                </form>
            </div>
        </x-modal-frame>
    </div>
</x-app-layout>

