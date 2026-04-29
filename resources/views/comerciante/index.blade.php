<x-app-layout>
    <div
        class="p-6 lg:p-8"
        x-data="{
            tab: 'todos',
            search: '',
            statusFilter: '',
            comercianteModal: null,
            selectedComerciante: null,
            rejectionReason: '',
            filterRow(status, nome, email, id) {
                const q = (this.search || '').toLowerCase().trim();
                const matchSearch = !q || 
                    (nome || '').toLowerCase().includes(q) || 
                    (email || '').toLowerCase().includes(q) || 
                    String(id).includes(q);
                const matchStatus = !this.statusFilter || status === this.statusFilter;
                return matchSearch && matchStatus;
            },
            openShow(u) {
                this.selectedComerciante = u;
                this.comercianteModal = 'show';
            },
            openApprove(u) {
                this.selectedComerciante = u;
                this.comercianteModal = 'approve';
            },
            openReject(u) {
                this.selectedComerciante = u;
                this.comercianteModal = 'reject';
                this.rejectionReason = '';
            }
        }"
    >
        <x-ui.page>
            @if (session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="alert">
                    {{ session('error') }}
                </div>
            @endif
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                </div>
            </div>

            <x-ui.metrics-grid class="-mt-6">
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Total de comerciantes</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $todos->count() }}</p>
                    <p class="mt-2 text-xs text-slate-500">Contas cadastradas na plataforma</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Pendentes</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $pendentes->count() }}</p>
                    <p class="mt-2 text-xs text-slate-500">Aguardando envio de documentação</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Aprovados</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $aprovados->count() }}</p>
                    <p class="mt-2 text-xs text-slate-500">Documentação validada</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                        </span>
                        <p class="text-sm font-medium">Atividade Recente</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $todos->where('created_at', '>=', now()->subDays(7))->count() }}</p>
                    <p class="mt-2 text-xs text-slate-500">Novos cadastros nos últimos 7 dias</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <x-ui.table-panel class="mt-8">
                <x-slot name="toolbar">
                    <div class="flex shrink-0 items-center gap-2 text-slate-800">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </span>
                        <h3 class="whitespace-nowrap text-sm font-semibold">Lista de comerciantes</h3>
                    </div>
                    <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
                        <div class="relative min-w-0 flex-1 sm:flex-[2]">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="search" x-model="search" placeholder="Buscar por nome, e-mail ou ID…" class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 app-input-focus focus:outline-none" />
                        </div>
                        <select x-model="statusFilter" class="min-h-[2.5rem] w-full min-w-0 flex-1 rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-8 text-sm text-slate-800 app-input-focus focus:outline-none sm:min-w-[12rem] sm:flex-1">
                            <option value="">Todos os status</option>
                            <option value="Aprovado">Aprovado</option>
                            <option value="Pendente">Pendente</option>
                        </select>
                    </div>
                </x-slot>

                <table class="min-w-full divide-y divide-brand-soft">
                    <thead class="app-thead-brand">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Nome / Empresa</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Contato</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Documento</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Cadastro</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-soft bg-white text-sm">
                        @foreach ($todos as $u)
                            @php
                                $status = 'Pendente';
                                $hasDocStatus = \Illuminate\Support\Facades\Schema::hasColumn('users', 'documentation_status');
                                
                                if ($hasDocStatus) {
                                    if ($u->documentation_status === 'approved') {
                                        $status = 'Aprovado';
                                    } elseif ($u->documentation_status === 'rejected') {
                                        $status = 'Reprovado';
                                    } elseif ($u->documentation_submitted_at) {
                                        $status = 'Documentos Enviados';
                                    }
                                } else {
                                    if ($u->documentation_submitted_at) {
                                        $status = 'Aprovado';
                                    }
                                }
                                
                                $payload = [
                                    'id' => $u->id,
                                    'name' => $u->name,
                                    'email' => $u->email,
                                    'phone' => $u->phone,
                                    'document' => $u->document,
                                    'status' => $status,
                                    'created_at' => $u->created_at?->format('d/m/Y H:i'),
                                    'company' => $u->company ? [
                                        'name' => $u->company->name,
                                        'cnpj' => $u->company->cnpj,
                                        'address' => $u->company->address,
                                        'city' => $u->company->city,
                                        'state' => $u->company->state,
                                        'faturamento' => number_format((float)$u->company->faturamento, 2, ',', '.'),
                                        'contrato_social_url' => $u->company->contrato_social_path ? asset('storage/' . $u->company->contrato_social_path) : null,
                                    ] : null,
                                    'rejection_reason' => $hasDocStatus ? $u->documentation_rejection_reason : null,
                                ];
                            @endphp
                            <tr x-show="filterRow(@js($status), @js($u->name), @js($u->email), @js((string)$u->id))" class="app-tr-hover-brand transition">
                                <td class="px-4 py-3 font-medium text-slate-800">#{{ $u->id }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-col">
                                        <span class="font-bold text-slate-900">{{ $u->name }}</span>
                                        <span class="text-[10px] text-slate-400 uppercase font-semibold">{{ $u->company?->name ?: 'Sem empresa' }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-col">
                                        <span class="text-slate-700">{{ $u->email }}</span>
                                        <span class="text-xs text-slate-400">{{ $u->phone ?: '—' }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $u->document ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($hasDocStatus)
                                        @if ($u->documentation_status === 'approved')
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800">Aprovado</span>
                                        @elseif ($u->documentation_status === 'rejected')
                                            <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800">Reprovado</span>
                                        @elseif ($u->documentation_submitted_at)
                                            <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800">Documentos Enviados</span>
                                        @else
                                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">Pendente</span>
                                        @endif
                                    @else
                                        @if ($u->documentation_submitted_at)
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800">Aprovado</span>
                                        @else
                                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">Pendente</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    <div class="flex flex-col">
                                        <span>{{ $u->created_at?->format('d/m/Y') }}</span>
                                        <span class="text-[10px] text-slate-400">{{ $u->created_at?->format('H:i') }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" @click="openShow(@js($payload))" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-50 hover:text-blue-600 transition" title="Ver detalhes">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </button>
                                        @if ($hasDocStatus)
                                            @if ($u->documentation_status !== 'approved')
                                                <button type="button" @click="openApprove(@js($payload))" class="rounded-lg p-1.5 text-slate-400 hover:bg-emerald-50 hover:text-emerald-600 transition" title="Aprovar">
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                </button>
                                            @endif
                                            @if ($u->documentation_status !== 'rejected' && $u->documentation_status !== 'approved')
                                                <button type="button" @click="openReject(@js($payload))" class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600 transition" title="Reprovar">
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-ui.table-panel>

            {{-- Modais --}}
            <template x-teleport="body">
                <div>
                    {{-- Modal Show --}}
                    <x-modal-frame open-when="comercianteModal === 'show'" close-with="comercianteModal = null" max-class="max-w-2xl">
                        <div class="p-6" x-if="selectedComerciante">
                            <div class="mb-6 flex items-center justify-between border-b border-slate-100 pb-4">
                                <h3 class="text-xl font-bold text-slate-800">Detalhes do Comerciante</h3>
                                <span :class="{
                                    'bg-emerald-100 text-emerald-800': selectedComerciante.status === 'Aprovado',
                                    'bg-red-100 text-red-800': selectedComerciante.status === 'Reprovado',
                                    'bg-blue-100 text-blue-800': selectedComerciante.status === 'Documentos Enviados',
                                    'bg-amber-100 text-amber-800': selectedComerciante.status === 'Pendente'
                                }" class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider" x-text="selectedComerciante.status"></span>
                            </div>

                            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div class="space-y-4">
                                    <div>
                                        <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Dados Pessoais</p>
                                        <p class="mt-1 text-sm font-semibold text-slate-700" x-text="selectedComerciante.name"></p>
                                        <p class="text-xs text-slate-500" x-text="selectedComerciante.email"></p>
                                        <p class="text-xs text-slate-500" x-text="selectedComerciante.phone || 'Sem telefone'"></p>
                                        <p class="text-xs text-slate-500" x-text="selectedComerciante.document || 'Sem documento'"></p>
                                    </div>

                                    <div x-show="selectedComerciante.company">
                                        <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Dados da Empresa</p>
                                        <p class="mt-1 text-sm font-semibold text-slate-700" x-text="selectedComerciante.company?.name"></p>
                                        <p class="text-xs text-slate-500" x-text="'CNPJ: ' + (selectedComerciante.company?.cnpj || '—')"></p>
                                        <p class="text-xs text-slate-500" x-text="'Faturamento: R$ ' + (selectedComerciante.company?.faturamento || '0,00')"></p>
                                        <p class="text-xs text-slate-500" x-text="(selectedComerciante.company?.address || '') + ', ' + (selectedComerciante.company?.city || '') + ' - ' + (selectedComerciante.company?.state || '')"></p>
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    <div>
                                        <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Documentação</p>
                                        <div class="mt-2">
                                            <template x-if="selectedComerciante.company?.contrato_social_url">
                                                <a :href="selectedComerciante.company.contrato_social_url" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-100 transition">
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                    Visualizar Contrato Social
                                                </a>
                                            </template>
                                            <template x-if="!selectedComerciante.company?.contrato_social_url">
                                                <p class="text-sm italic text-slate-400">Nenhum documento enviado ainda.</p>
                                            </template>
                                        </div>
                                    </div>

                                    <div x-show="selectedComerciante.status === 'Reprovado'">
                                        <p class="text-[10px] font-bold uppercase tracking-widest text-red-400">Motivo da Reprovação</p>
                                        <p class="mt-1 text-sm text-red-600 italic" x-text="selectedComerciante.rejection_reason"></p>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-8 flex justify-end gap-3 border-t border-slate-100 pt-6">
                                <button @click="comercianteModal = null" class="rounded-xl bg-slate-100 px-6 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-200 transition">Fechar</button>
                                <template x-if="selectedComerciante.status !== 'Aprovado'">
                                    <button @click="openApprove(selectedComerciante)" class="btn-brand-glow rounded-xl px-6 py-2.5 text-sm font-bold">Aprovar Agora</button>
                                </template>
                            </div>
                        </div>
                    </x-modal-frame>

                    {{-- Modal Approve --}}
                    <x-modal-frame open-when="comercianteModal === 'approve'" close-with="comercianteModal = null" max-class="max-w-md">
                        <div class="p-6 text-center" x-if="selectedComerciante">
                            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                                <svg class="h-10 w-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <h3 class="text-xl font-bold text-slate-800">Aprovar Comerciante?</h3>
                            <p class="mt-2 text-sm text-slate-600">Você está prestes a aprovar o comerciante <span class="font-bold text-slate-800" x-text="selectedComerciante.name"></span>. Isso liberará o acesso completo ao painel.</p>
                            
                            <form :action="`{{ url('/comerciante') }}/${selectedComerciante.id}/approve`" method="POST" class="mt-8 flex flex-col gap-3">
                                @csrf
                                <button type="submit" class="btn-brand-glow w-full rounded-xl py-3 text-sm font-bold">Sim, Aprovar Comerciante</button>
                                <button type="button" @click="comercianteModal = null" class="w-full rounded-xl bg-slate-100 py-3 text-sm font-bold text-slate-600 hover:bg-slate-200 transition">Cancelar</button>
                            </form>
                        </div>
                    </x-modal-frame>

                    {{-- Modal Reject --}}
                    <x-modal-frame open-when="comercianteModal === 'reject'" close-with="comercianteModal = null" max-class="max-w-md">
                        <div class="p-6" x-if="selectedComerciante">
                            <div class="text-center">
                                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-red-100 text-red-600">
                                    <svg class="h-10 w-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </div>
                                <h3 class="text-xl font-bold text-slate-800">Reprovar Comerciante</h3>
                                <p class="mt-2 text-sm text-slate-600">Informe o motivo da reprovação para <span class="font-bold text-slate-800" x-text="selectedComerciante.name"></span>.</p>
                            </div>
                            
                            <form :action="`{{ url('/comerciante') }}/${selectedComerciante.id}/reject`" method="POST" class="mt-6">
                                @csrf
                                <div>
                                    <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-1">Motivo da Reprovação</label>
                                    <textarea name="reason" x-model="rejectionReason" required class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500" rows="4" placeholder="Ex: Documento ilegível, CNPJ inválido..."></textarea>
                                </div>
                                <div class="mt-6 flex flex-col gap-3">
                                    <button type="submit" class="w-full rounded-xl bg-red-600 py-3 text-sm font-bold text-white hover:bg-red-700 transition shadow-lg shadow-red-200">Confirmar Reprovação</button>
                                    <button type="button" @click="comercianteModal = null" class="w-full rounded-xl bg-slate-100 py-3 text-sm font-bold text-slate-600 hover:bg-slate-200 transition">Cancelar</button>
                                </div>
                            </form>
                        </div>
                    </x-modal-frame>
                </div>
            </template>
        </x-ui.page>
    </div>
</x-app-layout>
