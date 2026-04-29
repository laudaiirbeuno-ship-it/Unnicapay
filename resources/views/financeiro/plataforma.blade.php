<x-app-layout>
    <div class="p-6 lg:p-8">
        <x-ui.page>
            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Financeiro da plataforma</h1>
                    <p class="text-sm text-slate-500">Visão global e controle administrativo de saldos e ajustes.</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('financeiro.saques-aprovacao.index') }}" class="btn-brand-glow rounded-xl px-4 py-2 text-sm font-semibold">Fila de aprovação</a>
                </div>
            </div>

            @if (session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">{{ session('error') }}</div>
            @endif
            @if (session('warning'))
                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">{{ session('warning') }}</div>
            @endif

            <x-ui.metrics-grid :columns="3">
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Saldo disponível global</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($saldoDisponivelGlobal, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Soma de todos os tenants</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Saldo pendente global</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($saldoPendenteGlobal, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Valores em liquidação</p>
                </x-ui.panel>
                <x-ui.panel>
                    <div class="flex items-center gap-2 text-slate-700">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </span>
                        <p class="text-sm font-medium">Saldo bloqueado global</p>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-neutral-950">R$ {{ number_format($saldoBloqueadoGlobal, 2, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">Valores retidos</p>
                </x-ui.panel>
            </x-ui.metrics-grid>

            <div class="mt-8 grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <x-ui.table-panel>
                        <x-slot name="toolbar">
                            <div class="flex shrink-0 items-center gap-2 text-slate-800">
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                                </span>
                                <h3 class="whitespace-nowrap text-sm font-semibold">Saques em processamento</h3>
                            </div>
                        </x-slot>

                        <table class="min-w-full divide-y divide-brand-soft">
                            <thead class="app-thead-brand">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Beneficiário</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ação</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-brand-soft bg-white text-sm">
                                @forelse ($saquesEmProcessamento as $sp)
                                    <tr class="app-tr-hover-brand transition">
                                        <td class="px-4 py-3 font-medium text-slate-800">#{{ $sp->id }}</td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-col">
                                                <span class="font-bold text-slate-900">{{ $sp->user->name ?? '—' }}</span>
                                                <span class="text-[10px] text-slate-400 uppercase font-semibold">ID: {{ $sp->user_id }}</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 font-bold text-slate-900">R$ {{ number_format((float) $sp->valor, 2, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <form method="POST" action="{{ route('financeiro.saques.concluir', $sp) }}">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700 transition-colors shadow-sm">Concluir</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-12 text-center text-slate-500">Nenhum saque em processamento.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </x-ui.table-panel>
                </div>

                <div class="space-y-6">
                    <div id="ajustes" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm scroll-mt-24">
                        <div class="flex items-center gap-2 border-b border-slate-100 pb-4 mb-4">
                            <svg class="h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                            <h2 class="text-base font-bold text-slate-800">Ajuste de Saldo</h2>
                        </div>
                        <form method="POST" action="{{ route('financeiro.ajuste') }}" class="space-y-4">
                            @csrf
                            <div>
                                <label class="text-[10px] font-bold uppercase tracking-wider text-slate-400" for="adj-user">ID do Utilizador</label>
                                <input id="adj-user" name="target_user_id" type="number" min="1" required class="mt-1 w-full rounded-xl border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500" value="{{ old('target_user_id') }}" placeholder="Ex: 123" />
                                @error('target_user_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="text-[10px] font-bold uppercase tracking-wider text-slate-400" for="adj-valor">Valor</label>
                                <input id="adj-valor" name="valor" type="text" required class="mt-1 w-full rounded-xl border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Ex: 10.50 ou -5.00" value="{{ old('valor') }}" />
                                @error('valor') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="text-[10px] font-bold uppercase tracking-wider text-slate-400" for="adj-motivo">Motivo</label>
                                <textarea id="adj-motivo" name="motivo" rows="3" required class="mt-1 w-full rounded-xl border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500">{{ old('motivo') }}</textarea>
                                @error('motivo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <button type="submit" class="w-full btn-brand-glow rounded-xl py-2.5 text-sm font-bold">Registar Lançamento</button>
                        </form>
                    </div>

                    <div class="rounded-2xl border border-blue-100 bg-blue-50/50 p-4">
                        <div class="flex gap-3">
                            <svg class="h-5 w-5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <div class="text-xs text-blue-800 leading-relaxed">
                                <p class="font-bold mb-1 uppercase tracking-wider">Aviso Administrativo</p>
                                <p>Ajustes criam lançamentos em partidas dobradas e nunca editam o histórico. Use apenas para correções auditadas.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </x-ui.page>
    </div>
</x-app-layout>
