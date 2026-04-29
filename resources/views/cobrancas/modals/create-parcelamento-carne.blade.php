<x-modal-frame open-when="cobrancaModal === 'create'" close-with="cobrancaModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">{{ $createModalTitle }}</h4>
                <p class="text-xs text-slate-500">{{ $createModalHint }}</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700" @click="cobrancaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <form method="POST" action="{{ route('cobrancas.store') }}" class="max-h-[min(80vh,720px)] overflow-y-auto px-6 py-5">
        @csrf
        <input type="hidden" name="return_to" value="{{ $returnToRoute }}" />
        <input type="hidden" name="charge_kind" value="{{ $createChargeKind }}" />
        <input type="hidden" name="recurrence_frequency" value="monthly" />
        <div class="space-y-5">
            <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
                <span class="app-report-strip-icon h-9 w-9 shrink-0">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </span>
                <span class="text-sm font-semibold tracking-tight text-blue-950">Cliente e plano</span>
            </div>
            <div class="grid grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="pc-create-client">Cliente <span class="text-red-600">*</span></label>
                    <select id="pc-create-client" name="client_id" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="">Selecione…</option>
                        @foreach ($clientes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="pc-create-amount">Valor total (R$) <span class="text-red-600">*</span></label>
                    <input id="pc-create-amount" name="amount" type="number" step="0.01" min="0.01" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="pc-create-parcels">Número de parcelas <span class="text-red-600">*</span></label>
                    <input id="pc-create-parcels" name="recurrence_total_cycles" type="number" min="2" max="240" value="12" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="pc-create-cat">Referência / categoria</label>
                    <input id="pc-create-cat" name="category" type="text" placeholder="{{ $listingKind === 'carne' ? 'Ex.: Carnê loja X' : 'Ex.: Compra equipamento' }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="pc-create-status">Status <span class="text-red-600">*</span></label>
                    <select id="pc-create-status" name="status" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        <option value="Pendente" selected>Pendente</option>
                        <option value="Pago">Pago</option>
                        <option value="Vencido">Vencido</option>
                    </select>
                </div>
            </div>

            <div class="border-t border-slate-200/90 pt-5">
                <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
                    <span class="app-report-strip-icon h-9 w-9 shrink-0">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                    <span class="text-sm font-semibold tracking-tight text-blue-950">Datas e forma de pagamento</span>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="pc-create-issued">Emissão <span class="text-red-600">*</span></label>
                    <input id="pc-create-issued" name="issued_at" type="date" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="pc-create-due">1.º vencimento <span class="text-red-600">*</span></label>
                    <input id="pc-create-due" name="due_date" type="date" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="pc-create-paid">Data de pagamento (se já liquidado)</label>
                    <input id="pc-create-paid" name="paid_at" type="date" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="pc-create-pm">Forma de pagamento</label>
                    <select id="pc-create-pm" name="payment_method" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                        @forelse ($enabledChargeMethods as $method)
                            <option value="{{ $method }}">{{ $chargeMethodLabels[$method] ?? $method }}</option>
                        @empty
                            <option value="" disabled selected>Nenhum meio ativo</option>
                        @endforelse
                    </select>
                </div>
            </div>

            @include('cobrancas.partials.charge-terms-fields', ['mode' => 'create', 'idPrefix' => 'pc-ct'])

            @if (! empty($offerClientBase))
                <input type="hidden" name="sync_clientbase" value="1" />
            @endif
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
            <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="cobrancaModal = null">Cancelar</button>
            <button type="submit" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold">Guardar</button>
        </div>
    </form>
</x-modal-frame>
