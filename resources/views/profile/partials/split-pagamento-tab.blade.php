@php
    $splitTab = $splitTab ?? null;
    $mode = old('split_commission_mode', $user->split_commission_mode ?? 'percent');
@endphp

<div x-show="tab === 'split-pagamento'" x-cloak class="space-y-6">
    <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 pb-4 pt-6">
            <h2 class="text-base font-semibold text-neutral-950">Split de pagamento</h2>
            <p class="mt-1 text-sm text-slate-600">
                Defina a sua comissão em <strong>percentual</strong> sobre cada transação liquidada ou um <strong>valor fixo</strong> por transação (o menor entre o fixo e o valor da cobrança).
                Os valores entram em <strong>saldo pendente</strong> e passam a <strong>disponível</strong> após o prazo antifraude configurado no servidor.
            </p>
        </div>

        <form method="post" action="{{ route('profile.split-pagamento.update') }}" class="flex flex-col border-b border-slate-100">
            @csrf
            @method('patch')
            <div class="grid gap-5 px-6 py-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <span class="block text-sm font-medium text-slate-700">Modo de comissão</span>
                    <div class="mt-2 flex flex-wrap gap-4 text-sm">
                        <label class="inline-flex items-center gap-2">
                            <input type="radio" name="split_commission_mode" value="percent" @checked($mode === 'percent') class="rounded border-slate-300 text-[var(--brand,#1d4ed8)]" />
                            Percentual (%)
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="radio" name="split_commission_mode" value="fixed" @checked($mode === 'fixed') class="rounded border-slate-300 text-[var(--brand,#1d4ed8)]" />
                            Valor fixo (R$)
                        </label>
                    </div>
                </div>
                <div>
                    <label for="split_commission_percent" class="block text-sm font-medium text-slate-700">Percentual (%)</label>
                    <input
                        id="split_commission_percent"
                        name="split_commission_percent"
                        type="number"
                        step="0.0001"
                        min="0"
                        max="100"
                        value="{{ old('split_commission_percent', $user->split_commission_percent) }}"
                        class="app-input-focus mt-1 block w-full max-w-xs rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none"
                    />
                    <p class="mt-1 text-xs text-slate-500">Se vazio, usa o valor predefinido em <code class="rounded bg-slate-100 px-1">.env</code> (FINANCE_DEFAULT_*_SPLIT_PERCENT).</p>
                </div>
                <div>
                    <label for="split_commission_fixed" class="block text-sm font-medium text-slate-700">Valor fixo (R$)</label>
                    <input
                        id="split_commission_fixed"
                        name="split_commission_fixed"
                        type="number"
                        step="0.01"
                        min="0"
                        value="{{ old('split_commission_fixed', $user->split_commission_fixed) }}"
                        class="app-input-focus mt-1 block w-full max-w-xs rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none"
                    />
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-5 border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                <button type="submit" class="btn-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium">
                    <x-profile.svg-icon name="action-save" class="h-5 w-5" />
                    Salvar configuração de split
                </button>
            </div>
        </form>

        @if ($splitTab)
            <div class="px-6 py-5">
                <p class="text-sm text-slate-600">
                    Total ganho com split (todas as liquidações):
                    <strong class="text-neutral-950">R$ {{ number_format((float) $splitTab['total_ganho'], 2, ',', '.') }}</strong>
                </p>

                <form method="get" action="{{ route('profile.edit') }}" class="mt-4 flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="split-pagamento" />
                    <div>
                        <label for="split_from" class="block text-xs font-medium text-slate-600">De</label>
                        <input id="split_from" type="date" name="split_from" value="{{ $splitTab['split_from'] }}" class="app-input-focus mt-1 rounded-lg border border-slate-200 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label for="split_to" class="block text-xs font-medium text-slate-600">Até</label>
                        <input id="split_to" type="date" name="split_to" value="{{ $splitTab['split_to'] }}" class="app-input-focus mt-1 rounded-lg border border-slate-200 px-3 py-2 text-sm" />
                    </div>
                    <button type="submit" class="btn-outline-brand-glow rounded-lg px-4 py-2 text-sm font-medium">Filtrar</button>
                </form>

                <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
                            <tr>
                                <th class="px-4 py-2">Data</th>
                                <th class="px-4 py-2">Origem</th>
                                <th class="px-4 py-2">Tipo</th>
                                <th class="px-4 py-2">Valor transação</th>
                                <th class="px-4 py-2">%</th>
                                <th class="px-4 py-2">Comissão</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($splitTab['paginator'] as $row)
                                @php
                                    $chargeAmount = $row->transacao?->charge?->amount;
                                    $tipo = $row->role === \App\Models\PaymentSplit::ROLE_SUPERADMIN ? 'Superadmin' : 'Admin revenda';
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-2 text-slate-800">{{ $row->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                    <td class="max-w-[200px] truncate px-4 py-2 text-slate-700" title="{{ $row->sourceUser?->name }}">{{ $row->sourceUser?->name ?? '—' }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $tipo }}</td>
                                    <td class="whitespace-nowrap px-4 py-2 text-slate-700">
                                        @if ($chargeAmount !== null)
                                            R$ {{ number_format((float) $chargeAmount, 2, ',', '.') }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-slate-600">
                                        @if ($row->percentage !== null)
                                            {{ rtrim(rtrim(number_format((float) $row->percentage, 4, ',', ''), '0'), ',') }}%
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-2 font-medium text-emerald-800">R$ {{ number_format((float) $row->amount, 2, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-slate-500">Nenhuma comissão de split registada ainda.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">
                    {{ $splitTab['paginator']->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
