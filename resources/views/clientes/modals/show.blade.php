<x-modal-frame open-when="clientModal === 'show'" close-with="clientModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Cliente</h4>
                <p class="text-xs text-slate-500">Detalhes do cadastro</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100" @click="clientModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="max-h-[min(70vh,560px)] space-y-5 overflow-y-auto px-6 py-5 text-sm">
        <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
            <span class="app-report-strip-icon h-9 w-9 shrink-0">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </span>
            <span class="text-sm font-semibold tracking-tight text-blue-950">Dados pessoais</span>
        </div>
        <dl class="grid grid-cols-2 gap-x-3 gap-y-4">
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Nome</dt>
                <dd class="mt-0.5 font-medium text-slate-900" x-text="formCliente.name || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">CPF/CNPJ</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formCliente.document || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">WhatsApp</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formCliente.phone || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">E-mail</dt>
                <dd class="mt-0.5 break-all text-slate-800" x-text="formCliente.email || '—'"></dd>
            </div>
        </dl>
        <div class="border-t border-slate-200/90 pt-5">
            <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
                <span class="app-report-strip-icon h-9 w-9 shrink-0">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-1.941-1.997M9 12h6m-6 0a3 3 0 106.002 0M9 12a3 3 0 016.002 0"/></svg>
                </span>
                <span class="text-sm font-semibold tracking-tight text-blue-950">Acesso ao painel</span>
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-x-3 gap-y-4">
                <div class="min-w-0">
                    <dt class="text-xs font-medium text-slate-500">Grupo de permissão</dt>
                    <dd class="mt-0.5 text-slate-800" x-text="formCliente.portal_role_label || '—'"></dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs font-medium text-slate-500">E-mail de login</dt>
                    <dd class="mt-0.5 break-all text-slate-800" x-text="formCliente.portal_login_email || '—'"></dd>
                </div>
            </dl>
        </div>
        <div class="border-t border-slate-200/90 pt-5">
            <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
                <span class="app-report-strip-icon h-9 w-9 shrink-0">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
                <span class="text-sm font-semibold tracking-tight text-blue-950">Endereço</span>
            </div>
        </div>
        <dl class="grid grid-cols-2 gap-x-3 gap-y-4">
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Logradouro</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formCliente.street || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Número</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formCliente.number || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Complemento</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formCliente.complement || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Bairro</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formCliente.neighborhood || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">CEP</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formCliente.zip_code || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">Cidade</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formCliente.city || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">UF</dt>
                <dd class="mt-0.5 text-slate-800" x-text="formCliente.state || '—'"></dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500">País</dt>
                <dd class="mt-0.5 text-slate-600">Brasil</dd>
            </div>
        </dl>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200/90 bg-slate-50/90 px-6 py-4">
        <button type="button" class="btn-outline-brand-glow min-h-[2.75rem] px-5 text-sm font-semibold" @click="clientModal = null">Fechar</button>
    </div>
</x-modal-frame>
