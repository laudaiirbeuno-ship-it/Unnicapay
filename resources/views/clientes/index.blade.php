<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            clientModal: null,
            openRowId: null,
            actionCliente: null,
            menuTop: 0,
            menuLeft: 0,
            search: '',
            statusFilter: '',
            formCliente: {
                id: null,
                name: '',
                document: '',
                phone: '',
                email: '',
                street: '',
                number: '',
                complement: '',
                neighborhood: '',
                city: '',
                state: '',
                zip_code: '',
                portal_role_label: '',
                portal_login_email: '',
            },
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
            normalizeCliente(c) {
                if (!c) {
                    return {
                        id: null,
                        name: '',
                        document: '',
                        phone: '',
                        email: '',
                        street: '',
                        number: '',
                        complement: '',
                        neighborhood: '',
                        city: '',
                        state: '',
                        zip_code: '',
                        portal_role_label: '',
                        portal_login_email: '',
                    };
                }
                return {
                    id: c.id,
                    name: c.name ?? '',
                    document: c.document ?? '',
                    phone: c.phone ?? '',
                    email: c.email ?? '',
                    street: c.street ?? '',
                    number: c.number ?? '',
                    complement: c.complement ?? '',
                    neighborhood: c.neighborhood ?? '',
                    city: c.city ?? '',
                    state: c.state ?? '',
                    zip_code: c.zip_code ?? '',
                    portal_role_label: c.portal_role_label ?? '',
                    portal_login_email: c.portal_login_email ?? '',
                };
            },
            toggleRowActions(id, $event, cliente) {
                if (this.openRowId === id) {
                    this.openRowId = null;
                    this.actionCliente = null;
                    return;
                }
                this.openRowId = id;
                this.actionCliente = cliente;
                const el = $event.currentTarget;
                const r = el.getBoundingClientRect();
                const w = 208;
                this.menuTop = r.bottom + 4;
                this.menuLeft = Math.min(window.innerWidth - w - 8, Math.max(8, r.right - w));
            },
            openCreate() {
                this.clientModal = 'create';
                this.openRowId = null;
                setTimeout(() => window.initMoneyMasks?.(), 50);
            },
            openEdit(c) {
                this.formCliente = this.normalizeCliente(c);
                this.clientModal = 'edit';
                this.openRowId = null;
                setTimeout(() => window.initMoneyMasks?.(), 50);
            },
            openShow(c) {
                this.formCliente = this.normalizeCliente(c);
                this.clientModal = 'show';
                this.openRowId = null;
            },
            openDelete(c) {
                this.formCliente = this.normalizeCliente(c);
                this.clientModal = 'delete';
                this.openRowId = null;
            },
        }"
        @if ($errors->any())
            x-init="clientModal = 'create'"
        @else
            x-init="
                try {
                    const p = new URLSearchParams(window.location.search);
                    if (p.get('novo') === '1') clientModal = 'create';
                } catch (e) {}
            "
        @endif
        @keydown.escape.window="clientModal = null; openRowId = null"
    >
        <x-ui.page>
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                    <p class="font-medium">Corrija os campos abaixo e tente novamente.</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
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
                        <button
                            type="button"
                            class="btn-brand-glow inline-flex min-h-[3rem] shrink-0 items-center justify-center gap-2 rounded-xl px-6 text-base font-semibold sm:min-w-[11rem]"
                            @click="openCreate()"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Novo cliente
                        </button>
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
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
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
                                $payloadCliente = [
                                    'id' => $cliente->id,
                                    'name' => $cliente->name,
                                    'document' => $cliente->document,
                                    'phone' => $cliente->phone,
                                    'email' => $cliente->email,
                                    'street' => $cliente->street,
                                    'number' => $cliente->number,
                                    'complement' => $cliente->complement,
                                    'neighborhood' => $cliente->neighborhood,
                                    'city' => $cliente->city,
                                    'state' => $cliente->state,
                                    'zip_code' => $cliente->zip_code,
                                    'portal_role_label' => $cliente->portalUser?->role?->label(),
                                    'portal_login_email' => $cliente->portalUser?->email,
                                ];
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
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition app-icon-action-btn"
                                        @click.stop="toggleRowActions('c{{ $cliente->id }}', $event, @js($payloadCliente))"
                                        aria-label="Ações do cliente"
                                        :aria-expanded="openRowId === 'c{{ $cliente->id }}'"
                                    >
                                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-sm text-slate-500">Nenhum cliente cadastrado.</td>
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

            <template x-teleport="body">
                <div
                    x-show="openRowId !== null"
                    x-cloak
                    x-transition
                    class="app-actions-menu fixed z-[200] w-52 min-w-[13rem] rounded-xl border border-blue-200/90 bg-white p-1 shadow-xl shadow-slate-900/10 ring-1 ring-blue-100/80"
                    :style="`top:${menuTop}px;left:${menuLeft}px`"
                    @click.outside="openRowId = null; actionCliente = null"
                >
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openShow(actionCliente); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Ver detalhes</span>
                    </button>
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openEdit(actionCliente); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Editar cliente</span>
                    </button>
                    <a :href="actionCliente ? `{{ url('/cobrancas/criar') }}?cliente=${actionCliente.id}` : '#'" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Cobrar cliente</span>
                    </a>
                    <a :href="actionCliente ? `{{ url('/clientes') }}/${actionCliente.id}/historico` : '#'" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Ver histórico</span>
                    </a>
                    <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-red-50 hover:text-red-700" @click="openDelete(actionCliente); openRowId = null">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-red-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Excluir cliente</span>
                    </button>
                </div>
            </template>

            @include('clientes.modals.create')
            @include('clientes.modals.edit')
            @include('clientes.modals.show')
            @include('clientes.modals.delete')
        </x-ui.page>
    </div>
</x-app-layout>
