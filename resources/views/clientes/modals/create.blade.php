<x-modal-frame open-when="clientModal === 'create'" close-with="clientModal = null" max-class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 border-b border-slate-200/90 px-6 py-4">
        <div class="flex items-center gap-3">
            <span class="app-modal-icon-tile h-11 w-11">
                <svg class="h-6 w-6 text-current" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
            </span>
            <div>
                <h4 class="text-lg font-semibold text-blue-950">Novo cliente</h4>
                <p class="text-xs text-slate-500">Preencha os dados para cadastrar</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700" @click="clientModal = null" aria-label="Fechar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <form method="POST" action="{{ route('clientes.store') }}" class="max-h-[min(80vh,720px)] overflow-y-auto px-6 py-5">
        @csrf
        <div class="space-y-5">
            <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
                <span class="app-report-strip-icon h-9 w-9 shrink-0">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </span>
                <span class="text-sm font-semibold tracking-tight text-blue-950">Dados pessoais</span>
            </div>
            <div class="grid grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="create-name">Nome <span class="text-red-600">*</span></label>
                    <input id="create-name" name="name" type="text" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="create-document">CPF/CNPJ</label>
                    <input id="create-document" name="document" type="text" value="{{ old('document') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="create-phone">WhatsApp</label>
                    <input id="create-phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="Ex.: 11987654321" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    <p class="mt-1 text-[11px] text-slate-500">As mensagens de cobrança serão enviadas para este número.</p>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="create-email">E-mail</label>
                    <input id="create-email" name="email" type="email" value="{{ old('email') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
            </div>

            <div class="border-t border-slate-200/90 pt-5">
                <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
                    <span class="app-report-strip-icon h-9 w-9 shrink-0">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-1.941-1.997M9 12h6m-6 0a3 3 0 106.002 0M9 12a3 3 0 016.002 0"/></svg>
                    </span>
                    <span class="text-sm font-semibold tracking-tight text-blue-950">Acesso ao painel</span>
                </div>
                <p class="mt-2 text-xs text-slate-500">O cliente passa a ter utilizador próprio. Escolha o grupo, o e-mail de login e uma palavra-passe forte.</p>
                <div class="mt-4 grid grid-cols-1 gap-x-3 gap-y-4 sm:grid-cols-2 sm:gap-x-4">
                    <div class="min-w-0 sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="create-role-id">Grupo de permissão <span class="text-red-600">*</span></label>
                        <select id="create-role-id" name="role_id" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                            <option value="" disabled {{ old('role_id') ? '' : 'selected' }}>Selecione…</option>
                            @foreach ($assignableRoles ?? [] as $role)
                                <option value="{{ $role->id }}" @selected((string) old('role_id') === (string) $role->id)>
                                    {{ $role->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('role_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="min-w-0 sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="create-portal-email">E-mail de login <span class="text-red-600">*</span></label>
                        <input id="create-portal-email" name="portal_email" type="email" value="{{ old('portal_email') }}" required autocomplete="off" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" placeholder="utilizador@exemplo.com" />
                        @error('portal_email')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="create-portal-password">Palavra-passe <span class="text-red-600">*</span></label>
                        <input id="create-portal-password" name="password" type="password" required autocomplete="new-password" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                        @error('password')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-medium text-slate-600" for="create-portal-password-confirmation">Confirmar palavra-passe <span class="text-red-600">*</span></label>
                        <input id="create-portal-password-confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">Mínimo 10 caracteres, com maiúsculas, minúsculas, números e símbolos.</p>
            </div>

            <div class="border-t border-slate-200/90 pt-5">
                <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
                    <span class="app-report-strip-icon h-9 w-9 shrink-0">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    <span class="text-sm font-semibold tracking-tight text-blue-950">Endereço</span>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="create-street">Logradouro</label>
                    <input id="create-street" name="street" type="text" value="{{ old('street') }}" placeholder="Rua, avenida…" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="create-number">Número</label>
                    <input id="create-number" name="number" type="text" value="{{ old('number') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="create-complement">Complemento</label>
                    <input id="create-complement" name="complement" type="text" value="{{ old('complement') }}" placeholder="Apto, bloco, sala…" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="create-neighborhood">Bairro</label>
                    <input id="create-neighborhood" name="neighborhood" type="text" value="{{ old('neighborhood') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="create-zip">CEP</label>
                    <input id="create-zip" name="zip_code" type="text" value="{{ old('zip_code') }}" placeholder="00000-000" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="create-city">Cidade</label>
                    <input id="create-city" name="city" type="text" value="{{ old('city') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600" for="create-state">UF</label>
                    <input id="create-state" name="state" type="text" value="{{ old('state') }}" maxlength="2" placeholder="SP" class="w-full uppercase rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-500" for="create-country-ro">País</label>
                    <input id="create-country-ro" type="text" value="Brasil" readonly tabindex="-1" class="w-full cursor-default rounded-lg border border-dashed border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600" />
                </div>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200/90 pt-4">
            <button type="button" class="inline-flex min-h-[2.75rem] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50" @click="clientModal = null">Cancelar</button>
            <button type="submit" class="btn-brand-glow inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold">Salvar cliente</button>
        </div>
    </form>
</x-modal-frame>
