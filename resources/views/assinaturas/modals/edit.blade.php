<x-modal-frame open-when="assinaturaModal === 'edit'" close-with="assinaturaModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Editar assinatura</h4>
                <p class="text-xs text-slate-500">Plano do catálogo, cliente e cobrança</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="assinaturaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    @if ($planosCatalogo->isEmpty())
        <div class="space-y-4 px-6 py-5">
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                <p class="font-medium">Nenhum plano cadastrado</p>
                <p class="mt-1">Crie um plano em <a href="{{ route('meus-planos.index') }}" class="app-text-brand font-semibold underline">Meus planos</a>.</p>
            </div>
            <div class="flex justify-end border-t border-slate-200/90 pt-4">
                <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="assinaturaModal = null">Fechar</button>
            </div>
        </div>
    @else
        <form method="POST" class="max-h-[min(80vh,720px)] overflow-y-auto px-6 py-5" x-bind:action="'{{ url('/assinaturas') }}/' + (formAssinatura.id || '')">
            @csrf
            @method('PUT')
            <div class="space-y-5">
                <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
                    <span class="app-report-strip-icon h-9 w-9 shrink-0">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </span>
                    <span class="text-sm font-semibold tracking-tight text-blue-950">Dados da assinatura</span>
                </div>
                <div class="grid grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                    <div class="min-w-0 sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Cliente <span class="text-red-600">*</span></label>
                        <select name="client_id" x-model="formAssinatura.client_id" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            @foreach ($clientes as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-0 sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Plano do catálogo <span class="text-red-600">*</span></label>
                        <select name="plano_id" x-model="formAssinatura.plano_id" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            <option value="" disabled>Selecione um plano…</option>
                            @foreach ($planosCatalogo as $pl)
                                <option value="{{ $pl->id }}">
                                    {{ $pl->nome }} — {{ \App\Models\Plano::tipoLabel($pl->tipo) }} — R$ {{ number_format((float) $pl->valor, 2, ',', '.') }}
                                    @if ($pl->status !== \App\Models\Plano::STATUS_ATIVO)
                                        — inativo
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Ao trocar o plano, o valor e o período da cobrança na integração seguem o tipo do plano: semanal, mensal ou anual.</p>
                    </div>
                    <div class="min-w-0 sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Total de ciclos</label>
                        <input name="total_cycles" type="number" min="1" max="240" x-model="formAssinatura.total_cycles" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                    <div class="min-w-0 sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Próxima cobrança <span class="text-red-600">*</span></label>
                        <input name="next_charge_date" type="date" x-model="formAssinatura.next_charge_date" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                        <p class="mt-1 text-xs text-slate-500">Atualiza o dia de vencimento mensal entre 1 e 28 na API remota.</p>
                    </div>
                    <div class="min-w-0 sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Status <span class="text-red-600">*</span></label>
                        <select name="status" x-model="formAssinatura.status" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            <option value="ativa">Ativa</option>
                            <option value="pausada">Pausada</option>
                            <option value="cancelada">Cancelada</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
                <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="assinaturaModal = null">Cancelar</button>
                <button type="submit" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold">Salvar alterações</button>
            </div>
        </form>
    @endif
</x-modal-frame>
