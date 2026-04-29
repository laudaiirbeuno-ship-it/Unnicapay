<x-modal-frame open-when="cobrancaModal === 'charge-card'" close-with="cobrancaModal = null" max-class="max-w-xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-50 ring-1 ring-blue-200/80">
                <svg class="h-6 w-6 text-blue-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Cobrar no cartão</h4>
                <p class="text-xs text-slate-500">POST /v1/transações/cartão_de_cobrança</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="cobrancaModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <form method="POST" class="space-y-4 px-6 py-5" x-bind:action="'{{ url('/cobrancas') }}/' + (formCobranca.id || '') + '/cobrar-cartao'">
        @csrf
        <div class="grid grid-cols-1 gap-4">
            <div>
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nome do titular</label>
                <input type="text" name="holder_name" required autocomplete="cc-name" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-200" />
            </div>
            <div>
                <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Número do cartão</label>
                <input type="text" name="card_number" required inputmode="numeric" autocomplete="cc-number" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-200" />
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Mês</label>
                    <input type="text" name="expiration_month" required placeholder="MM" inputmode="numeric" autocomplete="cc-exp-month" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-200" />
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ano</label>
                    <input type="text" name="expiration_year" required placeholder="AAAA" inputmode="numeric" autocomplete="cc-exp-year" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-200" />
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">CVV</label>
                    <input type="password" name="cvv" required inputmode="numeric" autocomplete="cc-csc" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-200" />
                </div>
            </div>
        </div>

        <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
            A cobrança <strong class="text-slate-700" x-text="'#' + String(formCobranca.id || '').padStart(4, '0')"></strong> será enviada para processamento imediato.
        </p>

        <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200/90 bg-slate-50/90 -mx-6 -mb-5 px-6 py-4">
            <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="cobrancaModal = null">Cancelar</button>
            <button type="submit" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold">Cobrar cartão</button>
        </div>
    </form>
</x-modal-frame>
