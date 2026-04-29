<div id="finance-chat-widget" class="fixed bottom-4 right-3 z-[420] sm:bottom-5 sm:right-5">
    <button
        id="finance-chat-toggle"
        type="button"
        class="group flex h-14 w-14 items-center justify-center rounded-full border border-white/20 bg-[var(--brand,#1d4ed8)] text-white shadow-[0_12px_28px_-12px_rgba(15,23,42,0.6)] transition hover:brightness-110"
        title="Assistente financeiro IA"
        aria-label="Abrir chat financeiro IA"
    >
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7.5 8.25h9m-9 3h5.25m-8.25 6 2.422-1.615A2.25 2.25 0 0 1 8.17 15.25h8.08A2.25 2.25 0 0 0 18.5 13V7A2.25 2.25 0 0 0 16.25 4.75h-8.5A2.25 2.25 0 0 0 5.5 7v8A2.25 2.25 0 0 0 7.75 17.25H4.5Z" />
        </svg>
    </button>

    <section
        id="finance-chat-panel"
        class="absolute bottom-[4.35rem] right-0 hidden h-[23rem] w-[min(95vw,24.5rem)] max-w-[calc(100vw-1rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl sm:bottom-[4.6rem] sm:max-w-[calc(100vw-2rem)]"
        aria-label="Chat financeiro IA"
    >
        <header class="flex items-center justify-between border-b border-slate-200 bg-gradient-to-r from-slate-50 to-white px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-[var(--brand,#1d4ed8)] text-sm font-bold text-white shadow-sm">DD</span>
                <div>
                    <p class="text-sm font-semibold text-slate-900">Dindin GPT</p>
                    <p class="text-xs text-slate-500">Seu parceiro de finanças em tempo real</p>
                </div>
            </div>
            <button id="finance-chat-close" type="button" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700" aria-label="Fechar chat">×</button>
        </header>

        <div id="finance-chat-messages" class="finance-chat-scroll h-[12.5rem] space-y-3 overflow-y-auto bg-slate-50 px-4 py-4">
            <article class="max-w-[92%] rounded-xl bg-white px-3 py-2 text-sm text-slate-700 shadow-sm">
                Olá, eu sou o Dindin GPT. Pergunte, por exemplo: "Qual é minha inadimplência total?".
            </article>
        </div>

        <div class="border-t border-slate-200 bg-white px-3 pt-2">
            <div id="finance-chat-shortcuts" class="finance-chat-shortcuts mb-2 flex gap-2 overflow-x-auto pb-1">
                <button type="button" data-shortcut="Qual é minha inadimplência total?" class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">Inadimplência</button>
                <button type="button" data-shortcut="Qual é meu saldo do mês?" class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">Saldo do mês</button>
                <button type="button" data-shortcut="Quanto tenho a receber em aberto?" class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">A receber</button>
                <button type="button" data-shortcut="Quantos clientes inadimplentes eu tenho?" class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">Clientes inadimplentes</button>
            </div>
        </div>

        <form id="finance-chat-form" class="bg-white p-3">
            <label for="finance-chat-input" class="sr-only">Mensagem</label>
            <div class="flex items-center gap-2">
                <textarea id="finance-chat-input" rows="1" maxlength="1500" placeholder="Digite sua pergunta" class="min-h-[2.7rem] flex-1 resize-none rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-800 outline-none focus:border-[var(--brand,#1d4ed8)]"></textarea>
                <button type="submit" class="h-[2.7rem] rounded-lg bg-[var(--brand,#1d4ed8)] px-4 text-sm font-semibold text-white transition hover:brightness-110">
                    Enviar
                </button>
            </div>
            <p id="finance-chat-status" class="mt-2 text-xs text-slate-400"></p>
        </form>
    </section>
</div>

