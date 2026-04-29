{{-- Contas bancárias para recebimentos e saques (integração central com automação AJAX). --}}
@php
    $ui = $bankAccountsUi ?? ['available' => false, 'needs_customer' => true, 'banks' => [], 'accounts' => [], 'error' => null];
    $bankOptionValue = static function (array $b): string {
        $v = data_get($b, 'uuid') ?? data_get($b, 'code') ?? data_get($b, 'bank_code') ?? data_get($b, 'id');

        return is_scalar($v) ? (string) $v : '';
    };
    $bankOptionLabel = static function (array $b) use ($bankOptionValue): string {
        $code = data_get($b, 'code') ?? data_get($b, 'bank_code') ?? '';
        $name = data_get($b, 'name') ?? data_get($b, 'full_name') ?? data_get($b, 'description') ?? '';

        return trim(($code !== '' ? $code : '') . ($name !== '' ? ' — '.$name : ''));
    };
@endphp

<div x-show="tab === 'contas-bancarias'" x-cloak class="space-y-6">
    <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 pb-4 pt-6">
            <h2 class="text-base font-semibold text-neutral-950">Contas bancárias</h2>
            <p class="mt-1 text-sm text-slate-600">Registe as contas onde recebe transferências e associe a chave PIX usada nos saques.</p>
        </div>

        <div class="space-y-6 px-6 py-5" x-data="bankAccountsManager()">
            @if (! $ui['available'])
                <div class="rounded-xl border border-amber-200 bg-amber-50/90 px-4 py-3 text-sm text-amber-950">
                    Configure o seu token de integração (Integrações) para carregar bancos e contas.
                </div>
            @elseif ($ui['needs_customer'])
                <div class="rounded-xl border border-amber-200 bg-amber-50/90 px-4 py-3 text-sm text-amber-950">
                    É necessário que o seu perfil esteja associado ao sistema de pagamentos (identificador de contacto). Ative o registo automático em Integrações ou confirme o vínculo do seu utilizador.
                </div>
            @elseif ($ui['error'] !== null)
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                    {{ $ui['error'] }}
                </div>
            @endif

            @if ($ui['available'] && ! $ui['needs_customer'] && $ui['error'] === null)
                <div>
                    <p class="text-sm font-medium text-slate-800">Contas registadas</p>
                    <div x-ref="accountsList" class="mt-3">
                        <template x-if="accounts.length === 0">
                            <p class="text-sm text-slate-500">Carregando contas...</p>
                        </template>
                        <ul x-show="accounts.length > 0" class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                            <template x-for="(acc, idx) in accounts" :key="acc.uuid || acc.id">
                                <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-900">
                                            <span x-text="acc.bank_code || '—'"></span>
                                            <template x-if="acc.agency">
                                                <span class="font-normal text-slate-600">· Ag. <span x-text="acc.agency"></span></span>
                                            </template>
                                        </p>
                                        <p class="mt-0.5 font-mono text-xs text-slate-600">
                                            Conta <span x-text="acc.account"></span>
                                            <template x-if="acc.account_digit">
                                                -<span x-text="acc.account_digit"></span>
                                            </template>
                                            <template x-if="acc.pix_key">
                                                <span class="mt-1 block text-slate-700">PIX: <span x-text="acc.pix_key.substring(0, 48)"></span></span>
                                            </template>
                                            <template x-if="acc.uuid">
                                                <span class="block truncate text-slate-400" :title="acc.uuid"><span x-text="acc.uuid.substring(0, 40)"></span></span>
                                            </template>
                                        </p>
                                    </div>
                                    <button @click="deleteBankAccount(acc.uuid || acc.id)" class="shrink-0 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50" type="button">Remover</button>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-6">
                    <p class="text-sm font-medium text-slate-800">Adicionar conta</p>
                    <form @submit.prevent="createBankAccount" class="mt-4 grid max-w-2xl gap-4 sm:grid-cols-2" x-ref="bankForm">
                        <div class="sm:col-span-2">
                            <label for="cb-bank-uuid" class="block text-sm font-medium text-slate-700">Banco</label>
                            <select id="cb-bank-uuid" x-model="formData.bank_uuid" required class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none">
                                <option value="" disabled>Carregando bancos...</option>
                            </select>
                            <p x-show="errors.bank_uuid" class="mt-1 text-xs text-red-600" x-text="errors.bank_uuid"></p>
                        </div>
                        <div>
                            <label for="cb-agency" class="block text-sm font-medium text-slate-700">Agência</label>
                            <input id="cb-agency" x-model="formData.agency" type="text" required maxlength="16" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <p x-show="errors.agency" class="mt-1 text-xs text-red-600" x-text="errors.agency"></p>
                        </div>
                        <div>
                            <label for="cb-account-type" class="block text-sm font-medium text-slate-700">Tipo</label>
                            <select id="cb-account-type" x-model="formData.account_type" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none">
                                <option value="checking">Corrente</option>
                                <option value="savings">Poupança</option>
                            </select>
                            <p x-show="errors.account_type" class="mt-1 text-xs text-red-600" x-text="errors.account_type"></p>
                        </div>
                        <div>
                            <label for="cb-account" class="block text-sm font-medium text-slate-700">Conta</label>
                            <input id="cb-account" x-model="formData.account" type="text" required maxlength="32" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <p x-show="errors.account" class="mt-1 text-xs text-red-600" x-text="errors.account"></p>
                        </div>
                        <div>
                            <label for="cb-account-dv" class="block text-sm font-medium text-slate-700">Dígito</label>
                            <input id="cb-account-dv" x-model="formData.account_dv" type="text" required maxlength="4" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <p x-show="errors.account_dv" class="mt-1 text-xs text-red-600" x-text="errors.account_dv"></p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="cb-pix-key" class="block text-sm font-medium text-slate-700">Chave PIX (recebimento / saques)</label>
                            <input id="cb-pix-key" x-model="formData.pix_key" type="text" maxlength="255" placeholder="E-mail, telefone, CPF, CNPJ ou chave aleatória" autocomplete="off" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <p class="mt-1 text-xs text-slate-500">Usada nos pedidos de saque para crédito na conta associada. Obrigatória para saque.</p>
                        </div>
                        <div class="sm:col-span-2">
                            <button :disabled="isSubmitting" class="btn-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium disabled:opacity-50" type="submit">
                                <x-profile.svg-icon name="action-save" class="h-5 w-5" />
                                <span x-show="!isSubmitting">Guardar conta</span>
                                <span x-show="isSubmitting">Guardando...</span>
                            </button>
                        </div>
                        <template x-if="formError">
                            <div class="sm:col-span-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" x-text="formError"></div>
                        </template>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
function bankAccountsManager() {
    const getCsrfToken = () => {
        const token = document.querySelector('meta[name="csrf-token"]');
        return token ? token.getAttribute('content') : '';
    };
    
    const defaultHeaders = () => ({
        'Content-Type': 'application/json',
        'X-CSRF-Token': getCsrfToken(),
        'Accept': 'application/json',
    });

    return {
        accounts: [],
        banks: [],
        formData: {
            bank_uuid: '',
            agency: '',
            account_type: 'checking',
            account: '',
            account_dv: '',
            pix_key: '',
        },
        errors: {},
        formError: '',
        isSubmitting: false,
        
        init() {
            this.loadBanks();
            this.loadAccounts();
        },
        
        async loadBanks() {
            try {
                const resp = await fetch('/api/v1/bancos', {
                    method: 'GET',
                    headers: defaultHeaders(),
                    credentials: 'include',
                });
                const data = await resp.json();
                if (!data.error && data.records) {
                    this.banks = data.records;
                    this.updateBankSelect();
                }
            } catch (e) {
                console.error('Erro ao carregar bancos:', e);
            }
        },
        
        updateBankSelect() {
            const select = document.getElementById('cb-bank-uuid');
            if (!select) return;
            
            const current = this.formData.bank_uuid;
            select.innerHTML = '<option value="">Selecione um banco…</option>';
            
            this.banks.forEach(bank => {
                const uuid = bank.uuid || bank.code || bank.id;
                const code = bank.code || bank.bank_code || '';
                const name = bank.name || bank.full_name || '';
                const label = code ? (name ? code + ' — ' + name : code) : name;
                
                const opt = document.createElement('option');
                opt.value = uuid;
                opt.textContent = label;
                select.appendChild(opt);
            });
            
            if (current) select.value = current;
        },
        
        async loadAccounts() {
            try {
                const resp = await fetch('/api/v1/contas_bancarias', {
                    method: 'GET',
                    headers: defaultHeaders(),
                    credentials: 'include',
                });
                const data = await resp.json();
                if (!data.error && data.records) {
                    this.accounts = data.records;
                }
            } catch (e) {
                console.error('Erro ao carregar contas:', e);
            }
        },
        
        async createBankAccount() {
            this.errors = {};
            this.formError = '';
            
            // Validação básica
            if (!this.formData.bank_uuid) {
                this.errors.bank_uuid = 'Banco é obrigatório.';
            }
            if (!this.formData.agency) {
                this.errors.agency = 'Agência é obrigatória.';
            }
            if (!this.formData.account) {
                this.errors.account = 'Conta é obrigatória.';
            }
            if (!this.formData.account_dv) {
                this.errors.account_dv = 'Dígito é obrigatório.';
            }
            
            if (Object.keys(this.errors).length > 0) {
                return;
            }
            
            this.isSubmitting = true;
            try {
                const resp = await fetch('/api/v1/contas_bancarias', {
                    method: 'POST',
                    headers: defaultHeaders(),
                    credentials: 'include',
                    body: JSON.stringify(this.formData),
                });
                
                const data = await resp.json();
                
                if (data.error) {
                    this.formError = data.message || 'Erro ao criar conta.';
                    return;
                }
                
                // Sucesso - atualiza lista e limpa formulário
                await this.loadAccounts();
                this.resetForm();
                
                // Mostra mensagem de sucesso (pode usar toast/notification)
                alert('Conta criada com sucesso!');
            } catch (e) {
                this.formError = 'Erro ao comunicar com servidor: ' + e.message;
            } finally {
                this.isSubmitting = false;
            }
        },
        
        async deleteBankAccount(uuid) {
            if (!uuid) return;
            
            if (!confirm('Remover esta conta da integração e do registo local?')) {
                return;
            }
            
            try {
                const resp = await fetch('/api/v1/contas_bancarias/' + encodeURIComponent(uuid), {
                    method: 'DELETE',
                    headers: defaultHeaders(),
                    credentials: 'include',
                });
                
                const data = await resp.json();
                
                if (data.error) {
                    alert('Erro ao remover: ' + data.message);
                    return;
                }
                
                // Atualiza lista
                await this.loadAccounts();
                alert('Conta removida com sucesso!');
            } catch (e) {
                alert('Erro ao comunicar: ' + e.message);
            }
        },
        
        resetForm() {
            this.formData = {
                bank_uuid: '',
                agency: '',
                account_type: 'checking',
                account: '',
                account_dv: '',
                pix_key: '',
            };
            this.errors = {};
            this.formError = '';
        },
    };
}
</script>
