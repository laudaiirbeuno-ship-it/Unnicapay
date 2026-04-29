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
            form: {
                id: null,
                client_id: '',
                title: '',
                description: '',
                total_amount: '',
                total_cycles: 1,
                payment_method: 'PIX',
                status: 'pending'
            },
            filter(status, nome, id, valor) {
                const q = (this.search || '').toLowerCase().trim();
                const matchSearch = !q || (nome || '').toLowerCase().includes(q) || String(id).includes(q) || String(valor).includes(q);
                const matchStatus = !this.statusFilter || status === this.statusFilter;
                return matchSearch && matchStatus;
            },
            toggleRowActions(id, $event, item) {
                if (this.openRowId === id) {
                    this.openRowId = null;
                    this.actionItem = null;
                    return;
                }
                this.openRowId = id;
                this.actionItem = item;
                const el = $event.currentTarget;
                const r = el.getBoundingClientRect();
                const w = 208;
                this.menuTop = r.bottom + 4;
                this.menuLeft = Math.min(window.innerWidth - w - 8, Math.max(8, r.right - w));
            },
            openCreate() {
                this.form = { id: null, client_id: '', title: '', description: '', total_amount: '', total_cycles: 1, payment_method: 'PIX', status: 'pending' };
                this.modal = 'create';
                this.openRowId = null;
                setTimeout(() => window.initMoneyMasks?.(), 50);
            },
            openEdit(item) {
                this.form = { ...item };
                this.modal = 'edit';
                this.openRowId = null;
                setTimeout(() => window.initMoneyMasks?.(), 50);
            },
            openDelete(item) {
                this.form = { ...item };
                this.modal = 'delete';
                this.openRowId = null;
            }
        }"
        @keydown.escape.window="modal = null; openRowId = null"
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
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V9"/></svg>
                        </span>
                        <p class="text-sm font-medium">Total de parcelamentos</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($total, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Volume total de registros</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Pagos</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($pagos, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs app-text-brand">{{ $pctPagos }}% do total · liquidados</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Pendentes</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($pendentes, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $pctPendentes }}% do total · em aberto</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Vencidos</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ number_format($vencidos, 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $pctVencidos }}% do total · em atraso</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.table-panel>
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Meus Parcelamentos</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <input type="search" x-model="search" placeholder="Buscar..." class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none" />
                        </div>
                        <button type="button" class="btn-brand-glow inline-flex min-h-[3rem] shrink-0 items-center justify-center gap-2 rounded-xl px-6 text-base font-semibold" @click="openCreate()">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Novo parcelamento
                        </button>
                        <form method="POST" action="{{ route('cobrancas.lote-clientbase') }}" class="shrink-0">
                            @csrf
                            <input type="hidden" name="charge_kind" value="parcelamento" />
                            <button type="submit" class="inline-flex min-h-[3rem] items-center justify-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-4 text-sm font-semibold text-blue-900 hover:bg-blue-100">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M7 11h10M9 15h6"/></svg>
                                Lote API (parcel.)
                            </button>
                        </form>
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-blue-100">
                    <thead class="bg-blue-50/90">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Título</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Cliente</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor Total</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Parcelas</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-blue-50 bg-white text-sm">
                        @forelse ($installments as $item)
                            <tr class="transition hover:bg-blue-50/50" x-show="filter(@js($item->status), @js($item->client->name ?? ''), @js($item->id), @js($item->total_amount))">
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $item->title }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->client->name ?? '—' }}</td>
                                <td class="px-4 py-3 font-bold text-slate-900">R$ {{ number_format($item->total_amount, 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->total_cycles }}x</td>
                                <td class="px-4 py-3">
                                    @if($item->status === 'paid')
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800">Pago</span>
                                    @elseif($item->status === 'pending')
                                        <span class="app-brand-badge">Pendente</span>
                                    @else
                                        <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-800">Vencido</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" class="app-icon-action-btn" @click.stop="toggleRowActions(@js($item->id), $event, @js($item))">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Nenhum registro encontrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($installments->hasPages())
                    <x-slot name="footer">{{ $installments->links() }}</x-slot>
                @endif
            </x-ui.table-panel>

            <template x-teleport="body">
                <div x-show="openRowId !== null" x-cloak x-transition class="app-actions-menu fixed z-[200] w-52 rounded-xl border border-blue-200 bg-white p-1 shadow-xl" :style="`top:${menuTop}px;left:${menuLeft}px`" @click.outside="openRowId = null">
                    <button type="button" class="app-actions-menu__btn w-full text-left rounded-lg px-2 py-1.5 text-xs font-medium text-slate-600 hover:bg-blue-50" @click="openEdit(actionItem); openRowId = null">Editar</button>
                    <button type="button" class="app-actions-menu__btn w-full text-left rounded-lg px-2 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50" @click="openDelete(actionItem); openRowId = null">Excluir</button>
                </div>
            </template>

            {{-- Modals --}}
            <x-modal-frame open-when="modal === 'create'" close-with="modal = null">
                <form method="POST" action="{{ route('parcelamento.store') }}" class="p-6">
                    @csrf
                    <h4 class="text-lg font-semibold mb-4 text-blue-950">Novo Parcelamento</h4>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-600">Título</label>
                            <input name="title" type="text" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600">Cliente</label>
                            <select name="client_id" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none">
                                <option value="">Selecione...</option>
                                @foreach($clientes as $c) <option value="{{ $c->id }}">{{ $c->name }}</option> @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-600">Valor Total</label>
                                <input name="total_amount" type="text" inputmode="decimal" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600">Parcelas</label>
                                <input name="total_cycles" type="number" min="1" value="1" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600">Descrição</label>
                            <textarea name="description" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none"></textarea>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" class="px-4 py-2 text-sm font-medium text-slate-600 border rounded-lg" @click="modal = null">Cancelar</button>
                        <button type="submit" class="btn-brand-glow px-4 py-2 text-sm font-medium rounded-lg">Criar</button>
                    </div>
                </form>
            </x-modal-frame>

            <x-modal-frame open-when="modal === 'edit'" close-with="modal = null">
                <form :action="`{{ url('/parcelamento') }}/${form.id}`" method="POST" class="p-6">
                    @csrf @method('PUT')
                    <h4 class="text-lg font-semibold mb-4 text-blue-950">Editar Parcelamento</h4>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-600">Título</label>
                            <input name="title" type="text" x-model="form.title" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600">Cliente</label>
                            <select name="client_id" x-model="form.client_id" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none">
                                @foreach($clientes as $c) <option value="{{ $c->id }}">{{ $c->name }}</option> @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-600">Valor Total</label>
                                <input name="total_amount" type="text" x-model="form.total_amount" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600">Parcelas</label>
                                <input name="total_cycles" type="number" x-model="form.total_cycles" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600">Status</label>
                            <select name="status" x-model="form.status" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:outline-none">
                                <option value="pending">Pendente</option>
                                <option value="paid">Pago</option>
                                <option value="overdue">Vencido</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" class="px-4 py-2 text-sm font-medium text-slate-600 border rounded-lg" @click="modal = null">Cancelar</button>
                        <button type="submit" class="btn-brand-glow px-4 py-2 text-sm font-medium rounded-lg">Salvar</button>
                    </div>
                </form>
            </x-modal-frame>

            <x-modal-frame open-when="modal === 'delete'" close-with="modal = null">
                <form :action="`{{ url('/parcelamento') }}/${form.id}`" method="POST" class="p-6">
                    @csrf @method('DELETE')
                    <h4 class="text-lg font-semibold mb-2 text-red-600">Excluir Parcelamento</h4>
                    <p class="text-sm text-slate-600 mb-6">Tem certeza que deseja excluir o parcelamento <strong x-text="form.title"></strong>? Esta ação não pode ser desfeita.</p>
                    <div class="flex justify-end gap-3">
                        <button type="button" class="px-4 py-2 text-sm font-medium text-slate-600 border rounded-lg" @click="modal = null">Cancelar</button>
                        <button type="submit" class="bg-red-600 text-white px-4 py-2 text-sm font-medium rounded-lg hover:bg-red-700">Excluir</button>
                    </div>
                </form>
            </x-modal-frame>
        </x-ui.page>
    </div>
</x-app-layout>
