@php
    use Illuminate\Support\Carbon;
    $company = $user->company;
    $accent = old('accent_color', $user->accent_color ?? '#1D4ED8');
    $headerAvatarInitials = 'U';
    $parts = preg_split('/\s+/', trim($user->name ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    if ($parts) {
        $headerAvatarInitials = collect($parts)->take(2)->map(fn ($s) => mb_strtoupper(mb_substr($s, 0, 1)))->implode('');
    }
    $badgeClass = static function (bool $online): string {
        return $online
            ? 'bg-emerald-100 text-emerald-800'
            : 'bg-slate-200 text-slate-700';
    };

    $profileTabs = [
        ['id' => 'dados', 'label' => 'Dados pessoais', 'icon' => 'tab-user'],
        ['id' => 'seguranca', 'label' => 'Segurança', 'icon' => 'tab-lock'],
        ['id' => 'empresa', 'label' => 'Dados da empresa', 'icon' => 'tab-building'],
        ['id' => 'personalizacao', 'label' => 'Personalização', 'icon' => 'tab-palette'],
        ['id' => 'integracoes', 'label' => 'Integrações', 'icon' => 'tab-integracoes'],
        ['id' => 'contas-bancarias', 'label' => 'Contas bancárias', 'icon' => 'tab-bank'],
        ['id' => 'politica-financeira', 'label' => 'Política Financeira', 'icon' => 'tab-integracoes'],
        ['id' => 'personalizacao-fatura', 'label' => 'Personalização de Fatura', 'icon' => 'tab-palette'],
        ['id' => 'meios-cobranca', 'label' => 'Meios de cobrança', 'icon' => 'tab-integracoes'],
        ['id' => 'regua-cobrancas', 'label' => 'Régua de cobranças', 'icon' => 'tab-integracoes'],
        ['id' => 'canais-notificacao', 'label' => 'Canais de notificação', 'icon' => 'tab-integracoes'],
        ['id' => 'logs', 'label' => 'Logs', 'icon' => 'tab-logs'],
        ['id' => 'perigo', 'label' => 'Zona de perigo', 'icon' => 'tab-danger'],
    ];
    if ($user->isAdminRevenda()) {
        $profileTabs = array_values(array_filter(
            $profileTabs,
            static fn (array $t): bool => ! in_array($t['id'], ['personalizacao', 'meios-cobranca', 'regua-cobrancas', 'canais-notificacao'], true)
        ));
    }
    if ($user->isSuperAdmin()) {
        $logIdx = array_search('logs', array_column($profileTabs, 'id'), true);
        if ($logIdx !== false) {
            array_splice($profileTabs, (int) $logIdx, 0, [[
                'id' => 'split-pagamento',
                'label' => 'Split de Pagamento',
                'icon' => 'tab-integracoes',
            ]]);
        }
    }
    $validProfileTabIds = array_column($profileTabs, 'id');
@endphp

<x-app-layout>
    <div
        class="mx-auto max-w-[1100px] px-4 pb-5 pt-7 sm:px-6 sm:pt-8 lg:px-8 lg:pt-9"
        x-data="{
            tab: @js($activeTab),
            personalEditing: false,
            logoutOpen: false,
            setTab(name) {
                this.tab = name;
                const u = new URL(window.location.href);
                u.searchParams.set('tab', name);
                window.history.replaceState({}, '', u);
            },
        }"
        x-init="
            const p = new URLSearchParams(window.location.search).get('tab');
            const validTabs = @json($validProfileTabIds);
            if (validTabs.includes(p)) tab = p;
        "
    >
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                @if (session('status') === 'profile-updated')
                    Dados pessoais atualizados.
                @elseif (session('status') === 'company-updated')
                    Dados da empresa salvos.
                @elseif (session('status') === 'customization-updated')
                    Personalização salva.
                @elseif (session('status') === 'password-updated')
                    Senha alterada com sucesso.
                @elseif (session('status') === '2fa-updated')
                    Preferência de 2FA atualizada.
                @elseif (session('status') === 'sessions-revoked')
                    Outras sessões foram encerradas.
                @elseif (session('status') === 'integrations-updated')
                    Configurações de integrações atualizadas.
                @elseif (session('status') === 'whatsapp-qr-generated')
                    QR Code gerado. Escaneie no WhatsApp para ligar esta conta.
                @elseif (session('status') === 'test-gemini-ok')
                    Gemini online.
                @elseif (session('status') === 'test-sms-ok')
                    SMSMarket online.
                @elseif (session('status') === 'test-sms-real-ok')
                    SMS real enviado com sucesso.
                @elseif (session('status') === 'test-smtp-ok')
                    SMTP online.
                @elseif (session('status') === 'test-smtp-real-ok')
                    E-mail real enviado com sucesso.
                @elseif (session('status') === 'test-whatsapp-ok')
                    WhatsApp online.
                @elseif (session('status') === 'test-google-ok')
                    Google OAuth online.
                @elseif (session('status') === 'test-clientbase-ok')
                    Integração de pagamentos acessível com este token.
                @elseif (session('status') === 'test-whatsapp-message-ok')
                    Mensagem de teste enviada no WhatsApp com sucesso.
                @elseif (session('status') === 'clientbase-customer-synced')
                    Espelho do contacto na Unnicapay atualizado (GET customer).
                @elseif (session('status') === 'bank-account-created')
                    Conta bancária registada.
                @elseif (session('status') === 'bank-account-deleted')
                    Conta bancária removida.
                @elseif (session('status') === 'split-settings-updated')
                    Configuração de split de pagamento salva.
                @elseif (session('status') === 'politica-financeira-updated')
                    Política financeira configurada.
                @elseif (session('status') === 'invoice-customization-updated')
                    Personalização de fatura salva.
                @else
                    Alterações salvas.
                @endif
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50/90 px-4 py-3 text-sm text-amber-950" role="alert">
                {{ session('warning') }}
            </div>
        @endif

        @if ($user->mustSubmitMerchantDocumentation())
            <div class="mb-6 rounded-xl border border-blue-200 bg-gradient-to-r from-blue-50 to-white px-4 py-4 shadow-sm" role="status">
                <p class="text-sm font-semibold text-neutral-950">Validação de conta obrigatória (comerciante)</p>
                <p class="mt-1 text-sm text-slate-600">
                    Preencha <strong>Dados pessoais</strong> (nome, telefone, documento), depois <strong>Dados da empresa</strong> (CNPJ, endereço, cidade, UF) e carregue o
                    <strong>contrato social</strong>. Em seguida use o botão «Enviar documentação para análise» na mesma aba. Até enviar, não é possível navegar no restante do sistema.
                </p>
            </div>
        @endif

        <div class="mb-4 space-y-4">
            @if ($profileMerchantInsights)
                <div>
                    <h2 class="text-lg font-semibold text-neutral-950">Resumo da sua base de clientes</h2>
                    <p class="mt-1 text-sm text-slate-600">Métricas reais dos clientes ligados à sua conta.</p>
                </div>

                <x-ui.metrics-grid>
                    @foreach ($profileMerchantInsights['kpis'] as $kpi)
                        @php
                            $tone = $kpi['tone'] ?? 'brand';
                            $iconClass = match ($tone) {
                                'red' => 'bg-red-100 text-red-700',
                                'emerald' => 'bg-emerald-100 text-emerald-800',
                                'amber' => 'bg-amber-100 text-amber-900',
                                default => 'app-bg-brand-soft app-text-brand',
                            };
                        @endphp
                        <x-ui.panel>
                            <div class="flex items-center gap-2 text-slate-700">
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg {{ $iconClass }}">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </span>
                                <p class="text-sm font-medium">{{ $kpi['title'] ?? '—' }}</p>
                            </div>
                            <p class="mt-3 text-2xl font-semibold text-neutral-950">{{ $kpi['value'] ?? '—' }}</p>
                            <p class="mt-2 text-xs text-slate-500">{{ $kpi['hint'] ?? '' }}</p>
                        </x-ui.panel>
                    @endforeach
                </x-ui.metrics-grid>

                <script type="application/json" id="profile-merchant-charts-payload">@json($profileMerchantInsights)</script>
                <x-ui.charts-grid>
                    <x-ui.chart-panel>
                        <x-slot name="heading">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                            </span>
                            <h3 class="text-sm font-semibold">Novos clientes (6 meses)</h3>
                        </x-slot>
                        <canvas id="profile-chart-1" class="max-h-full w-full"></canvas>
                    </x-ui.chart-panel>
                    <x-ui.chart-panel>
                        <x-slot name="heading">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/></svg>
                            </span>
                            <h3 class="text-sm font-semibold">Ativos vs inadimplentes</h3>
                        </x-slot>
                        <canvas id="profile-chart-2" class="max-h-full w-full"></canvas>
                    </x-ui.chart-panel>
                    <x-ui.chart-panel>
                        <x-slot name="heading">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 19V9m7 10V5m7 14v-7"/></svg>
                            </span>
                            <h3 class="text-sm font-semibold">Top 5 clientes por receita paga</h3>
                        </x-slot>
                        <canvas id="profile-chart-3" class="max-h-full w-full"></canvas>
                    </x-ui.chart-panel>
                    <x-ui.chart-panel>
                        <x-slot name="heading">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            </span>
                            <h3 class="text-sm font-semibold">Cobranças emitidas por mês</h3>
                        </x-slot>
                        <canvas id="profile-chart-4" class="max-h-full w-full"></canvas>
                    </x-ui.chart-panel>
                </x-ui.charts-grid>
            @endif

        </div>

        <div
            x-show="logoutOpen"
            x-cloak
            class="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 p-4"
            @keydown.escape.window="logoutOpen = false"
        >
            <div
                class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl"
                @click.outside="logoutOpen = false"
            >
                <h3 class="text-lg font-semibold text-neutral-950">Sair da conta?</h3>
                <p class="mt-2 text-sm text-slate-600">Tem certeza de que deseja encerrar a sessão? Será necessário iniciar sessão novamente para aceder ao painel.</p>
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="logoutOpen = false" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="w-full rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 sm:w-auto">Sim, sair</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Abas --}}
        <div class="mb-4 flex flex-wrap gap-3 border-b border-blue-200/80 pb-1">
            @foreach ($profileTabs as $t)
                <button
                    type="button"
                    @click="setTab('{{ $t['id'] }}')"
                    :class="tab === '{{ $t['id'] }}'
                        ? 'app-profile-tab-active shadow-sm'
                        : 'border-transparent text-slate-600 hover:border-blue-200 hover:bg-white/80'"
                    class="inline-flex items-center gap-2 rounded-t-lg border-b-2 px-3 py-2 text-sm font-medium transition"
                >
                    <x-profile.svg-icon :name="$t['icon']" class="h-5 w-5" />
                    {{ $t['label'] }}
                </button>
            @endforeach
        </div>

        {{-- 1. Dados pessoais --}}
        <div x-show="tab === 'dados'" x-cloak class="space-y-6">
            <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 pb-4 pt-6">
                    <h2 class="text-base font-semibold text-neutral-950">Dados pessoais</h2>
                    <p class="mt-1 text-sm text-slate-600">Informações da sua conta e identificação.</p>
                </div>

                <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="flex flex-col">
                    @csrf
                    @method('patch')

                    <div class="grid gap-5 px-6 py-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="name" class="block text-sm font-medium text-slate-700">Nome completo</label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name', $user->name) }}"
                                required
                                :readonly="!personalEditing"
                                :class="!personalEditing ? 'bg-slate-50 text-slate-600' : ''"
                                class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none"
                            />
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-slate-700">E-mail</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email', $user->email) }}"
                                required
                                :readonly="!personalEditing"
                                :class="!personalEditing ? 'bg-slate-50 text-slate-600' : ''"
                                class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none"
                            />
                            <x-input-error :messages="$errors->get('email')" class="mt-1" />
                        </div>

                        <div>
                            <label for="phone" class="block text-sm font-medium text-slate-700">Telefone (WhatsApp)</label>
                            <input
                                id="phone"
                                name="phone"
                                type="text"
                                value="{{ old('phone', $user->phone) }}"
                                placeholder="(00) 00000-0000"
                                :readonly="!personalEditing"
                                :class="!personalEditing ? 'bg-slate-50 text-slate-600' : ''"
                                class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none"
                            />
                            <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="document" class="block text-sm font-medium text-slate-700">CPF / CNPJ</label>
                            <input
                                id="document"
                                name="document"
                                type="text"
                                value="{{ old('document', $user->document) }}"
                                :readonly="!personalEditing"
                                :class="!personalEditing ? 'bg-slate-50 text-slate-600' : ''"
                                class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none"
                            />
                            <x-input-error :messages="$errors->get('document')" class="mt-1" />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="profile_photo" class="block text-sm font-medium text-slate-700">Foto de perfil</label>
                            <div class="mt-2 flex flex-wrap items-center gap-4">
                                @if ($user->profile_photo_path)
                                    <img
                                        src="{{ asset('storage/'.$user->profile_photo_path) }}"
                                        alt=""
                                        class="h-20 w-20 rounded-full object-cover ring-2 ring-blue-100"
                                    />
                                @else
                                    <div class="app-bg-brand-soft app-text-brand flex h-20 w-20 items-center justify-center rounded-full text-sm font-semibold ring-2 ring-blue-100">
                                        {{ $headerAvatarInitials ?? 'U' }}
                                    </div>
                                @endif
                                <input
                                    id="profile_photo"
                                    name="profile_photo"
                                    type="file"
                                    accept="image/*"
                                    :disabled="!personalEditing"
                                    class="input-file-brand block text-sm text-slate-600 disabled:opacity-50"
                                />
                            </div>
                            <x-input-error :messages="$errors->get('profile_photo')" class="mt-1" />
                        </div>
                    </div>

                    <div class="mt-auto flex flex-wrap items-center gap-5 border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                        <button
                            type="submit"
                            class="btn-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="!personalEditing"
                        >
                            <x-profile.svg-icon name="action-save" class="h-5 w-5" />
                            Salvar alterações
                        </button>
                        <button
                            type="button"
                            @click="personalEditing = true"
                            class="btn-outline-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium"
                        >
                            <x-profile.svg-icon name="action-edit" class="h-5 w-5" />
                            Editar dados
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 2. Segurança --}}
        <div x-show="tab === 'seguranca'" x-cloak class="space-y-6">
            <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 pb-4 pt-6">
                    <h2 class="text-base font-semibold text-neutral-950">Alterar senha</h2>
                    <p class="mt-1 text-sm text-slate-600">Use uma senha forte e exclusiva para esta conta.</p>
                </div>

                <form method="post" action="{{ route('password.update') }}" class="flex flex-col">
                    @csrf
                    @method('put')

                    <div class="space-y-4 px-6 py-5">
                        <div>
                            <label for="current_password" class="block text-sm font-medium text-slate-700">Senha atual</label>
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="app-input-focus mt-1 block w-full max-w-md rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1" />
                        </div>
                        <div>
                            <label for="password" class="block text-sm font-medium text-slate-700">Nova senha</label>
                            <input id="password" name="password" type="password" autocomplete="new-password" class="app-input-focus mt-1 block w-full max-w-md rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1" />
                        </div>
                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Confirmar senha</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="app-input-focus mt-1 block w-full max-w-md rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1" />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-5 border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                        <button type="submit" class="btn-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium">
                            <x-profile.svg-icon name="action-lock" class="h-5 w-5" />
                            Alterar senha
                        </button>
                    </div>
                </form>
            </div>

            <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 pb-4 pt-6">
                    <h2 class="text-base font-semibold text-neutral-950">Dupla autenticação (2FA)</h2>
                    <p class="mt-1 text-sm text-slate-600">Ative para exigir um segundo fator ao entrar (preferência salva; integração com app autenticador pode ser ativada depois).</p>
                </div>

                <form method="post" action="{{ route('profile.2fa.toggle') }}" class="flex flex-col">
                    @csrf
                    <input type="hidden" name="enabled" value="{{ $user->two_factor_enabled ? '0' : '1' }}">
                    <div class="flex flex-wrap items-center gap-5 border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                        <button type="submit" class="btn-outline-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium">
                            {{ $user->two_factor_enabled ? 'Desativar 2FA' : 'Ativar 2FA' }}
                        </button>
                        @if ($user->two_factor_enabled)
                            <span class="text-sm font-medium text-emerald-700">Ativo</span>
                        @endif
                    </div>
                </form>
            </div>

            <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 pb-4 pt-6">
                    <h2 class="text-base font-semibold text-neutral-950">Dispositivos conectados</h2>
                    <p class="mt-1 text-sm text-slate-600">Sessões ativas com este usuário (driver de sessão: {{ config('session.driver') }}).</p>
                </div>

                <div class="px-6 py-5">
                    @if (config('session.driver') !== 'database')
                        <p class="text-sm text-amber-800">Configure <code class="rounded bg-amber-100 px-1">SESSION_DRIVER=database</code> para listar dispositivos.</p>
                    @elseif ($sessions->isEmpty())
                        <p class="text-sm text-slate-500">Nenhuma sessão encontrada.</p>
                    @else
                        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                            @foreach ($sessions as $sess)
                                @php
                                    $last = Carbon::createFromTimestamp($sess->last_activity);
                                    $isCurrent = $sess->id === session()->getId();
                                @endphp
                                <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm {{ $isCurrent ? 'bg-blue-50/60' : '' }}">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-900">
                                            {{ $isCurrent ? 'Este dispositivo' : 'Outro dispositivo' }}
                                            <span class="text-slate-400">· {{ \Illuminate\Support\Str::limit($sess->id, 12, '…') }}</span>
                                        </p>
                                        <p class="text-xs text-slate-500">{{ $sess->ip_address ?? '—' }} · {{ \Illuminate\Support\Str::limit($sess->user_agent ?? '—', 80) }}</p>
                                        <p class="text-xs text-slate-400">Última atividade: {{ $last->diffForHumans() }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <form method="post" action="{{ route('profile.sessions.revoke') }}" class="flex flex-col" onsubmit="return confirm('Encerrar todas as outras sessões?');">
                    @csrf
                    <div class="flex flex-wrap items-center gap-5 border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                        <button type="submit" class="btn-outline-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium text-red-700 ring-red-200 hover:bg-red-50">
                            <x-profile.svg-icon name="action-sessions" class="h-5 w-5" />
                            Encerrar sessões
                        </button>
                    </div>
                </form>
            </div>

            <div class="rounded-2xl border border-blue-200/70 bg-white px-6 py-6 shadow-sm">
                <h2 class="text-base font-semibold text-neutral-950">Histórico de login</h2>
                <p class="mt-1 text-sm text-slate-600">Últimos acessos registrados nesta conta.</p>

                @if ($loginHistories->isEmpty())
                    <p class="mt-4 text-sm text-slate-500">Nenhum registro ainda (novos logins aparecem após o próximo acesso).</p>
                @else
                    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
                                <tr>
                                    <th class="px-4 py-2">Data</th>
                                    <th class="px-4 py-2">IP</th>
                                    <th class="px-4 py-2">Dispositivo / navegador</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($loginHistories as $h)
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-2 text-slate-800">{{ $h->created_at->format('d/m/Y H:i') }}</td>
                                        <td class="px-4 py-2 text-slate-700">{{ $h->ip_address ?? '—' }}</td>
                                        <td class="max-w-md px-4 py-2 text-slate-600">{{ \Illuminate\Support\Str::limit($h->user_agent ?? '—', 100) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- 3. Empresa --}}
        <div x-show="tab === 'empresa'" x-cloak class="space-y-6">
            <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 pb-4 pt-6">
                    <h2 class="text-base font-semibold text-neutral-950">Dados da empresa</h2>
                    <p class="mt-1 text-sm text-slate-600">Informações cadastrais e documentos da sua empresa no SaaS.</p>
                </div>

                <form method="post" action="{{ route('profile.empresa.update') }}" enctype="multipart/form-data" class="flex flex-col">
                    @csrf
                    @method('patch')

                    <div class="grid gap-5 px-6 py-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="company_name" class="block text-sm font-medium text-slate-700">Nome da empresa</label>
                            <input id="company_name" name="company_name" type="text" value="{{ old('company_name', $company->name) }}" required class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <x-input-error :messages="$errors->get('company_name')" class="mt-1" />
                        </div>
                        <div>
                            <label for="company_cnpj" class="block text-sm font-medium text-slate-700">CNPJ</label>
                            <input id="company_cnpj" name="company_cnpj" type="text" value="{{ old('company_cnpj', $company->cnpj) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <x-input-error :messages="$errors->get('company_cnpj')" class="mt-1" />
                        </div>
                        <div>
                            <label for="company_faturamento" class="block text-sm font-medium text-slate-700">Faturamento da empresa (R$)</label>
                            <input id="company_faturamento" name="company_faturamento" type="number" step="0.01" min="0" value="{{ old('company_faturamento', $company->faturamento) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <x-input-error :messages="$errors->get('company_faturamento')" class="mt-1" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="company_address" class="block text-sm font-medium text-slate-700">Endereço</label>
                            <input id="company_address" name="company_address" type="text" value="{{ old('company_address', $company->address) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <x-input-error :messages="$errors->get('company_address')" class="mt-1" />
                        </div>
                        <div>
                            <label for="company_city" class="block text-sm font-medium text-slate-700">Cidade</label>
                            <input id="company_city" name="company_city" type="text" value="{{ old('company_city', $company->city) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <x-input-error :messages="$errors->get('company_city')" class="mt-1" />
                        </div>
                        <div>
                            <label for="company_state" class="block text-sm font-medium text-slate-700">Estado (UF)</label>
                            <input id="company_state" name="company_state" type="text" maxlength="4" value="{{ old('company_state', $company->state) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <x-input-error :messages="$errors->get('company_state')" class="mt-1" />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700">Logo da empresa</label>
                            <div class="mt-2 flex flex-wrap items-center gap-4">
                                @if ($company->logo_path)
                                    <img src="{{ asset('storage/'.$company->logo_path) }}" alt="Logo" class="h-16 max-w-[200px] object-contain" />
                                @endif
                                <input name="company_logo" type="file" accept="image/*" class="input-file-brand block text-sm text-slate-600" />
                            </div>
                            <x-input-error :messages="$errors->get('company_logo')" class="mt-1" />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700">Contrato social da empresa</label>
                            @if ($company->contrato_social_path)
                                <p class="mt-1 text-xs text-slate-500">Arquivo atual: <a class="app-text-brand underline" href="{{ asset('storage/'.$company->contrato_social_path) }}" target="_blank" rel="noopener">abrir</a></p>
                            @endif
                            <input name="company_contrato_social" type="file" accept=".pdf,.jpg,.jpeg,.png" class="mt-2 block text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-700 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-white hover:file:bg-slate-800" />
                            <p class="mt-1 text-xs text-slate-500">PDF ou imagem, até 10 MB.</p>
                            <x-input-error :messages="$errors->get('company_contrato_social')" class="mt-1" />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-5 border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                        <button type="submit" class="btn-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium">
                            <x-profile.svg-icon name="action-save" class="h-5 w-5" />
                            Salvar empresa
                        </button>
                    </div>
                </form>
            </div>

            @if ($user->mustSubmitMerchantDocumentation())
                <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-300/80 bg-blue-50/50 shadow-sm">
                    <div class="border-b border-blue-100 px-6 pb-4 pt-6">
                        <h2 class="text-base font-semibold text-neutral-950">Envio para análise (comerciante)</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Depois de guardar os dados e o ficheiro do contrato social, envie tudo para a nossa equipa rever.
                        </p>
                    </div>
                    <form method="post" action="{{ route('profile.documentacao.enviar') }}" class="flex flex-col px-6 py-5">
                        @csrf
                        <p class="text-sm text-slate-600">
                            Ao clicar em enviar, confirma que os dados estão corretos. O acesso ao restante do painel ficará disponível de imediato após o envio.
                        </p>
                        <div class="mt-4">
                            <button type="submit" class="btn-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium">
                                <x-profile.svg-icon name="action-save" class="h-5 w-5" />
                                Enviar documentação para análise
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>

        {{-- 4. Personalização --}}
        <div x-show="tab === 'personalizacao'" x-cloak class="space-y-6">
            <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 pb-4 pt-6">
                    <h2 class="text-base font-semibold text-neutral-950">Personalização</h2>
                    <p class="mt-1 text-sm text-slate-600">Cor de marca, tema visual, identidade e dados do servidor.</p>
                </div>

                <form method="post" action="{{ route('profile.personalizacao.update') }}" enctype="multipart/form-data" class="flex flex-col">
                    @csrf
                    @method('patch')

                    <div class="space-y-8 px-6 py-5">
                    <div>
                        <label for="accent_color" class="block text-sm font-medium text-slate-700">Cor do sistema</label>
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            <input id="accent_color" name="accent_color" type="color" value="{{ $accent }}" class="h-10 w-16 cursor-pointer rounded border border-slate-200 bg-white p-0" />
                            <span class="text-sm text-slate-600">{{ $accent }}</span>
                        </div>
                        <x-input-error :messages="$errors->get('accent_color')" class="mt-1" />
                    </div>

                    <div>
                        <label for="ui_theme" class="block text-sm font-medium text-slate-700">Modo visual</label>
                        <select id="ui_theme" name="ui_theme" class="app-input-focus mt-1 block w-full max-w-sm rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none">
                            @php($uiTheme = old('ui_theme', $user->ui_theme ?: 'light'))
                            <option value="light" @selected($uiTheme === 'light')>Claro</option>
                            <option value="black" @selected($uiTheme === 'black')>Black</option>
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Define o tema principal do painel para esta conta.</p>
                        <x-input-error :messages="$errors->get('ui_theme')" class="mt-1" />
                    </div>

                    <div>
                        <label for="white_label_name" class="block text-sm font-medium text-slate-700">Nome do sistema (white label)</label>
                        <input id="white_label_name" name="white_label_name" type="text" value="{{ old('white_label_name', $user->white_label_name) }}" placeholder="Ex.: Minha marca" class="app-input-focus mt-1 block w-full max-w-lg rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                        <x-input-error :messages="$errors->get('white_label_name')" class="mt-1" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Logo do sistema</label>
                        @if ($user->white_label_logo_path)
                            <div class="mt-2">
                                <img src="{{ asset('storage/'.$user->white_label_logo_path) }}" alt="White label" class="h-12 object-contain" />
                            </div>
                        @endif
                        <input name="white_label_logo" type="file" accept="image/*" class="input-file-brand mt-2 block text-sm text-slate-600" />
                        <x-input-error :messages="$errors->get('white_label_logo')" class="mt-1" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Favicon</label>
                        <p class="mt-0.5 text-xs text-slate-500">ICO, PNG, SVG ou WebP. Máx. 512 KB.</p>
                        @if ($user->favicon_path)
                            <p class="mt-2 text-xs text-slate-600">Atual: <a href="{{ asset('storage/'.$user->favicon_path) }}" class="app-text-brand underline" target="_blank" rel="noopener">ver ficheiro</a></p>
                        @endif
                        <input name="favicon" type="file" accept=".ico,.png,.svg,.webp,.jpg,.jpeg" class="input-file-brand mt-2 block text-sm text-slate-600" />
                        <x-input-error :messages="$errors->get('favicon')" class="mt-1" />
                    </div>

                    <div>
                        <label for="server_name" class="block text-sm font-medium text-slate-700">Nome do servidor</label>
                        <input id="server_name" name="server_name" type="text" value="{{ old('server_name', $user->server_name) }}" placeholder="Identificação do servidor ou ambiente" class="app-input-focus mt-1 block w-full max-w-lg rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                        <x-input-error :messages="$errors->get('server_name')" class="mt-1" />
                    </div>

                    <div>
                        <label for="server_description" class="block text-sm font-medium text-slate-700">Descrição do servidor</label>
                        <textarea id="server_description" name="server_description" rows="3" placeholder="Descrição interna do servidor ou instância" class="app-input-focus mt-1 block w-full max-w-2xl rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none">{{ old('server_description', $user->server_description) }}</textarea>
                        <x-input-error :messages="$errors->get('server_description')" class="mt-1" />
                    </div>

                    </div>

                    <div class="flex flex-wrap items-center gap-5 border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                        <button type="submit" class="btn-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium">
                            <x-profile.svg-icon name="action-save" class="h-5 w-5" />
                            Salvar personalização
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 5. Integrações --}}
        <div x-show="tab === 'integracoes'" x-cloak class="space-y-6">
            <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 pb-4 pt-6">
                    <h2 class="text-base font-semibold text-neutral-950">Sessão de integrações</h2>
                    <p class="mt-1 text-sm text-slate-600">Configure Gemini, SMSMarket, SMTP, WhatsApp e Google OAuth.</p>
                </div>

                <form method="post" action="{{ route('profile.integracoes.update') }}" class="flex flex-col border-b border-slate-100">
                    @csrf
                    @method('patch')
                    <input type="hidden" name="return_tab" value="integracoes">
                    <div class="space-y-4 px-6 py-5">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900">Integração de pagamentos (Unnicapay)</p>
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $badgeClass((bool) $user->integration_clientbase_online) }}">
                                    {{ $user->integration_clientbase_online ? 'Online' : 'Offline' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                Cada utilizador (comerciante, admin e superadmin) deve configurar aqui o seu <strong>próprio token JWT / chave API</strong> da Unnicapay para conectar e operar.
                            </p>
                            <div class="mt-3">
                                <input type="hidden" name="integration_clientbase_enabled" value="0">
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="integration_clientbase_enabled" value="1" @checked(old('integration_clientbase_enabled', $user->integration_clientbase_enabled)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                                    Ativar cobranças via token próprio
                                </label>
                            </div>
                            <label class="mt-3 block text-xs font-medium text-slate-600" for="clientbase_api_token">Token da API (JWT)</label>
                            <input id="clientbase_api_token" name="clientbase_api_token" type="password" autocomplete="off" placeholder="Cole o seu token JWT da Unnicapay" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <p class="mt-1 text-xs text-slate-500">O token não é mostrado depois de guardado.</p>

                            @if ($user->isComerciante() && filled($user->clientbase_customer_uuid))
                                <div class="mt-4 rounded-xl border border-slate-200 bg-white px-3 py-3 shadow-sm">
                                    <p class="text-xs font-semibold text-slate-800">O seu contacto na Unnicapay (GET customer — espelho JSON)</p>
                                    <p class="mt-1 text-[11px] leading-relaxed text-slate-500">
                                        UUID: <code class="rounded bg-slate-100 px-1 text-slate-800">{{ $user->clientbase_customer_uuid }}</code>
                                        @if ($user->clientbaseAccount?->customer_record_synced_at)
                                            — atualizado em <span class="text-slate-700">{{ $user->clientbaseAccount->customer_record_synced_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                                        @endif
                                    </p>
                                    <form method="post" action="{{ route('profile.integracoes.clientbase.refresh-customer') }}" class="mt-2">
                                        @csrf
                                        <button type="submit" class="btn-outline-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Atualizar espelho na Unnicapay</button>
                                    </form>
                                    <pre class="mt-3 max-h-72 overflow-auto rounded-lg bg-slate-900 p-3 text-left text-[11px] leading-snug text-emerald-100" tabindex="0">{{ json_encode($user->clientbaseAccount?->customer_record_json ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                            @elseif ($user->isComerciante() && filled($user->clientbase_api_token) && !filled($user->clientbase_customer_uuid))
                                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50/70 px-3 py-3 shadow-sm">
                                    <p class="text-xs font-semibold text-amber-900">Registar contacto na Unnicapay</p>
                                    <p class="mt-1 text-xs text-amber-800">Ainda não tem um contacto (customer) registado na Unnicapay. Clique no botão abaixo para o registar automaticamente.</p>
                                    <form method="post" action="{{ route('profile.integracoes.clientbase.register-customer') }}" class="mt-2">
                                        @csrf
                                        <button type="submit" class="btn-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Registar como contacto</button>
                                    </form>
                                </div>
                            @endif

                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-3">
                                <button type="submit" class="btn-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Salvar</button>
                                <button formaction="{{ route('profile.integracoes.testar', 'clientbase') }}" formmethod="POST" class="btn-outline-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Testar conexão</button>
                            </div>
                        </div>
                    </div>
                </form>

                <form method="post" action="{{ route('profile.integracoes.update') }}" class="flex flex-col">
                    @csrf
                    @method('patch')
                    <input type="hidden" name="return_tab" value="integracoes">

                    <div class="space-y-6 px-6 py-5">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900">Gemini</p>
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $badgeClass((bool) $user->integration_gemini_online) }}">
                                    {{ $user->integration_gemini_online ? 'Online' : 'Offline' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Chave usada pelo chat financeiro IA deste utilizador.</p>
                            <label class="mt-3 block text-xs font-medium text-slate-600" for="gemini_api_key">API Key</label>
                            <input id="gemini_api_key" name="gemini_api_key" type="text" value="{{ old('gemini_api_key', $user->gemini_api_key) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-3">
                                <button type="submit" class="btn-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Salvar</button>
                                <button formaction="{{ route('profile.integracoes.testar', 'gemini') }}" formmethod="POST" class="btn-outline-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Testar conexão</button>
                            </div>
                        </div>

                        <div x-data="{ smsTestOpen: false }" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900">SMSMarket</p>
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $badgeClass((bool) $user->integration_sms_online) }}">
                                    {{ $user->integration_sms_online ? 'Online' : 'Offline' }}
                                </span>
                            </div>
                            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-medium text-slate-600" for="smsmarket_api_key">API Key</label>
                                    <input id="smsmarket_api_key" name="smsmarket_api_key" type="text" value="{{ old('smsmarket_api_key', $user->smsmarket_api_key) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600" for="smsmarket_sender">Remetente</label>
                                    <input id="smsmarket_sender" name="smsmarket_sender" type="text" value="{{ old('smsmarket_sender', $user->smsmarket_sender) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                                </div>
                            </div>
                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-3">
                                <button type="submit" class="btn-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Salvar</button>
                                <button formaction="{{ route('profile.integracoes.testar', 'smsmarket') }}" formmethod="POST" class="btn-outline-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Testar conexão</button>
                                <button type="button" @click="smsTestOpen = true" class="btn-outline-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Testar real</button>
                            </div>

                            <div
                                x-show="smsTestOpen"
                                x-cloak
                                class="fixed inset-0 z-[110] flex items-center justify-center bg-black/40 p-4"
                                @keydown.escape.window="smsTestOpen = false"
                            >
                                <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl" @click.outside="smsTestOpen = false">
                                    <h3 class="text-lg font-semibold text-neutral-950">Testar SMS real</h3>
                                    <p class="mt-2 text-sm text-slate-600">Informe um número com DDD para receber o SMS de teste.</p>

                                    <form method="post" action="{{ route('profile.integracoes.sms.test-message') }}" class="mt-4 space-y-3">
                                        @csrf
                                        <label class="block text-xs font-medium text-slate-600" for="sms_test_phone">Número de telefone</label>
                                        <input id="sms_test_phone" name="sms_test_phone" type="text" placeholder="Ex.: 11999999999" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />

                                        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                            <button type="button" @click="smsTestOpen = false" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</button>
                                            <button type="submit" class="btn-brand-glow rounded-lg px-4 py-2 text-sm font-medium">Enviar SMS</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div x-data="{ smtpTestOpen: false }" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900">SMTP (provedor de e-mail)</p>
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $badgeClass((bool) $user->integration_smtp_online) }}">
                                    {{ $user->integration_smtp_online ? 'Online' : 'Offline' }}
                                </span>
                            </div>
                            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-medium text-slate-600" for="smtp_host">Host</label>
                                    <input id="smtp_host" name="smtp_host" type="text" value="{{ old('smtp_host', $user->smtp_host) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600" for="smtp_port">Porta</label>
                                    <input id="smtp_port" name="smtp_port" type="number" min="1" max="65535" value="{{ old('smtp_port', $user->smtp_port) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600" for="smtp_encryption">Criptografia</label>
                                    <select id="smtp_encryption" name="smtp_encryption" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none">
                                        @php($enc = old('smtp_encryption', $user->smtp_encryption ?? ''))
                                        <option value="none" @selected($enc === '' || $enc === null || $enc === 'none')>Nenhuma</option>
                                        <option value="tls" @selected($enc === 'tls')>TLS</option>
                                        <option value="ssl" @selected($enc === 'ssl')>SSL</option>
                                        <option value="starttls" @selected($enc === 'starttls')>STARTTLS</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600" for="smtp_username">Utilizador</label>
                                    <input id="smtp_username" name="smtp_username" type="text" value="{{ old('smtp_username', $user->smtp_username) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600" for="smtp_password">Senha SMTP</label>
                                    <input id="smtp_password" name="smtp_password" type="password" value="{{ old('smtp_password', $user->smtp_password) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600" for="smtp_from_email">E-mail remetente</label>
                                    <input id="smtp_from_email" name="smtp_from_email" type="email" value="{{ old('smtp_from_email', $user->smtp_from_email) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-slate-600" for="smtp_from_name">Nome remetente</label>
                                    <input id="smtp_from_name" name="smtp_from_name" type="text" value="{{ old('smtp_from_name', $user->smtp_from_name) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                                </div>
                            </div>
                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-3">
                                <button type="submit" class="btn-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Salvar</button>
                                <button formaction="{{ route('profile.integracoes.testar', 'smtp') }}" formmethod="POST" class="btn-outline-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Testar conexão</button>
                                <button type="button" @click="smtpTestOpen = true" class="btn-outline-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Testar real</button>
                            </div>

                            <div
                                x-show="smtpTestOpen"
                                x-cloak
                                class="fixed inset-0 z-[110] flex items-center justify-center bg-black/40 p-4"
                                @keydown.escape.window="smtpTestOpen = false"
                            >
                                <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl" @click.outside="smtpTestOpen = false">
                                    <h3 class="text-lg font-semibold text-neutral-950">Testar SMTP real</h3>
                                    <p class="mt-2 text-sm text-slate-600">Informe um e-mail de destino para envio do teste.</p>

                                    <form method="post" action="{{ route('profile.integracoes.smtp.test-message') }}" class="mt-4 space-y-3">
                                        @csrf
                                        <label class="block text-xs font-medium text-slate-600" for="smtp_test_email">E-mail de destino</label>
                                        <input id="smtp_test_email" name="smtp_test_email" type="email" placeholder="email@dominio.com" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />

                                        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                            <button type="button" @click="smtpTestOpen = false" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</button>
                                            <button type="submit" class="btn-brand-glow rounded-lg px-4 py-2 text-sm font-medium">Enviar e-mail</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div x-data="{ whatsappTestOpen: false }" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900">WhatsApp (QR Code por utilizador)</p>
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $badgeClass((bool) $user->integration_whatsapp_online) }}">
                                    {{ $user->integration_whatsapp_online ? 'Online' : 'Offline' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Cada utilizador deve escanear o seu próprio número. Este número será usado para mensagens de cobrança e recuperação.</p>
                            <div class="mt-3">
                                <label class="block text-xs font-medium text-slate-600" for="whatsapp_session_name">Nome da sessão</label>
                                <input id="whatsapp_session_name" name="whatsapp_session_name" type="text" value="{{ old('whatsapp_session_name', $user->whatsapp_session_name ?: ('user_'.$user->id)) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                            </div>
                            <div class="mt-3 flex flex-wrap items-center gap-3 text-xs">
                                @if ($user->whatsapp_connected_at)
                                    <span class="rounded-full bg-emerald-100 px-2 py-1 font-medium text-emerald-800">Conectado em {{ $user->whatsapp_connected_at->format('d/m/Y H:i') }}</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2 py-1 font-medium text-amber-800">Ainda não conectado</span>
                                @endif
                            </div>
                            @if (session('whatsapp_qr'))
                                <div class="mt-4 rounded-xl border border-slate-200 bg-white p-3">
                                    <p class="mb-2 text-xs font-medium text-slate-600">Escaneie no WhatsApp:</p>
                                    <img src="{{ session('whatsapp_qr') }}" alt="QR Code WhatsApp" class="h-52 w-52 rounded-lg border border-slate-200 object-contain" />
                                </div>
                            @endif
                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-3">
                                <button type="submit" class="btn-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Salvar</button>
                                <button formaction="{{ route('profile.integracoes.testar', 'whatsapp') }}" formmethod="POST" class="btn-outline-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Testar conexão</button>
                                <a href="{{ route('profile.integracoes.whatsapp.qrcode') }}" class="btn-outline-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Gerar QR Code para escanear</a>
                                <button type="button" @click="whatsappTestOpen = true" class="btn-outline-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Testar mensagens</button>
                            </div>

                            <div
                                x-show="whatsappTestOpen"
                                x-cloak
                                class="fixed inset-0 z-[110] flex items-center justify-center bg-black/40 p-4"
                                @keydown.escape.window="whatsappTestOpen = false"
                            >
                                <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl" @click.outside="whatsappTestOpen = false">
                                    <h3 class="text-lg font-semibold text-neutral-950">Testar mensagens WhatsApp</h3>
                                    <p class="mt-2 text-sm text-slate-600">Insira um número com DDD para enviar uma mensagem de teste.</p>

                                    <form method="post" action="{{ route('profile.integracoes.whatsapp.test-message') }}" class="mt-4 space-y-3">
                                        @csrf
                                        <label class="block text-xs font-medium text-slate-600" for="whatsapp_test_phone">Número de WhatsApp</label>
                                        <input id="whatsapp_test_phone" name="whatsapp_test_phone" type="text" placeholder="Ex.: 5511999999999" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />

                                        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                            <button type="button" @click="whatsappTestOpen = false" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</button>
                                            <button type="submit" class="btn-brand-glow rounded-lg px-4 py-2 text-sm font-medium">Enviar teste</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900">Google OAuth (login e criação com Google)</p>
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $badgeClass((bool) $user->integration_google_online) }}">
                                    {{ $user->integration_google_online ? 'Online' : 'Offline' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Só com estas chaves ativas o login/registro Google será mostrado no sistema.</p>
                            <div class="mt-3">
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                    <input type="hidden" name="google_oauth_enabled" value="0">
                                    <input type="checkbox" name="google_oauth_enabled" value="1" @checked(old('google_oauth_enabled', $user->google_oauth_enabled)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                                    Ativar Google OAuth
                                </label>
                            </div>
                            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-medium text-slate-600" for="google_client_id">Client ID</label>
                                    <input id="google_client_id" name="google_client_id" type="text" value="{{ old('google_client_id', $user->google_client_id) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600" for="google_client_secret">Client Secret</label>
                                    <input id="google_client_secret" name="google_client_secret" type="text" value="{{ old('google_client_secret', $user->google_client_secret) }}" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none" />
                                </div>
                            </div>
                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-3">
                                <button type="submit" class="btn-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Salvar</button>
                                <button formaction="{{ route('profile.integracoes.testar', 'google') }}" formmethod="POST" class="btn-outline-brand-glow rounded-lg px-3 py-1.5 text-xs font-medium">Testar conexão</button>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-5 border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                        <button type="submit" class="btn-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium">
                            <x-profile.svg-icon name="action-save" class="h-5 w-5" />
                            Salvar integrações
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @include('profile.partials.contas-bancarias-tab', ['user' => $user, 'bankAccountsUi' => $bankAccountsUi])

        @include('profile.partials.politica-financeira-tab', ['user' => $user])

        @include('profile.partials.personalizacao-fatura-tab', ['user' => $user])

        {{-- 6. Meios de cobrança --}}
        <div x-show="tab === 'meios-cobranca'" x-cloak class="space-y-6">
            <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 pb-4 pt-6">
                    <h2 class="text-base font-semibold text-neutral-950">Meios de cobrança</h2>
                    <p class="mt-1 text-sm text-slate-600">Ative apenas os meios que podem aparecer na criação de cobranças.</p>
                </div>
                <form method="post" action="{{ route('profile.integracoes.update') }}" class="flex flex-col">
                    @csrf
                    @method('patch')
                    <input type="hidden" name="return_tab" value="meios-cobranca">
                    <div class="space-y-4 px-6 py-5">
                        <input type="hidden" name="allow_payment_pix" value="0">
                        <label class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            <span class="font-medium text-slate-800">PIX</span>
                            <input type="checkbox" name="allow_payment_pix" value="1" @checked(old('allow_payment_pix', $user->allow_payment_pix)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                        </label>

                        <input type="hidden" name="allow_payment_cartao" value="0">
                        <label class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            <span class="font-medium text-slate-800">Cartão de crédito</span>
                            <input type="checkbox" name="allow_payment_cartao" value="1" @checked(old('allow_payment_cartao', $user->allow_payment_cartao)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                        </label>

                        <input type="hidden" name="allow_payment_boleto" value="0">
                        <label class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            <span class="font-medium text-slate-800">Boleto</span>
                            <input type="checkbox" name="allow_payment_boleto" value="1" @checked(old('allow_payment_boleto', $user->allow_payment_boleto)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                        </label>

                        <input type="hidden" name="allow_payment_ted" value="0">
                        <label class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            <span class="font-medium text-slate-800">Transferência TED</span>
                            <input type="checkbox" name="allow_payment_ted" value="1" @checked(old('allow_payment_ted', $user->allow_payment_ted)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                        </label>

                        <input type="hidden" name="allow_payment_bolepix" value="0">
                        <label class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            <span class="font-medium text-slate-800">BolePix (boleto com QR Code PIX)</span>
                            <input type="checkbox" name="allow_payment_bolepix" value="1" @checked(old('allow_payment_bolepix', $user->allow_payment_bolepix)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                        </label>

                        <input type="hidden" name="allow_payment_cliente_escolhe" value="0">
                        <label class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            <span class="font-medium text-slate-800">Cliente escolhe na fatura (exibe todos os meios ativos)</span>
                            <input type="checkbox" name="allow_payment_cliente_escolhe" value="1" @checked(old('allow_payment_cliente_escolhe', $user->allow_payment_cliente_escolhe ?? true)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                        </label>
                    </div>

                    <div class="border-t border-slate-200 bg-slate-50/40 px-6 py-5">
                        <h3 class="text-sm font-semibold text-slate-900">Tipo de pagamento</h3>
                        <p class="mt-1 text-xs text-slate-600">Só aparece na criação/edição de cobrança quando a caixinha estiver marcada.</p>
                        <div class="mt-4 space-y-3">
                            <input type="hidden" name="allow_charge_type_unica" value="0">
                            <label class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
                                <span class="font-medium text-slate-800">Cobrança única</span>
                                <input type="checkbox" name="allow_charge_type_unica" value="1" @checked(old('allow_charge_type_unica', $user->allow_charge_type_unica ?? true)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                            </label>

                            <input type="hidden" name="allow_charge_type_recorrente" value="0">
                            <label class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
                                <span class="font-medium text-slate-800">Cobrança recorrente</span>
                                <input type="checkbox" name="allow_charge_type_recorrente" value="1" @checked(old('allow_charge_type_recorrente', $user->allow_charge_type_recorrente ?? true)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                            </label>

                            <input type="hidden" name="allow_charge_type_parcelamento" value="0">
                            <label class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
                                <span class="font-medium text-slate-800">Parcelamento</span>
                                <input type="checkbox" name="allow_charge_type_parcelamento" value="1" @checked(old('allow_charge_type_parcelamento', $user->allow_charge_type_parcelamento ?? true)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                            </label>

                            <input type="hidden" name="allow_charge_type_carne" value="0">
                            <label class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
                                <span class="font-medium text-slate-800">Carnê</span>
                                <input type="checkbox" name="allow_charge_type_carne" value="1" @checked(old('allow_charge_type_carne', $user->allow_charge_type_carne ?? true)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                            </label>

                            <input type="hidden" name="allow_charge_type_link_pagamento" value="0">
                            <label class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
                                <span class="font-medium text-slate-800">Link de pagamento</span>
                                <input type="checkbox" name="allow_charge_type_link_pagamento" value="1" @checked(old('allow_charge_type_link_pagamento', $user->allow_charge_type_link_pagamento ?? true)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                            </label>

                            <input type="hidden" name="allow_charge_type_crediario" value="0">
                            <label class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
                                <span class="font-medium text-slate-800">Crediário</span>
                                <input type="checkbox" name="allow_charge_type_crediario" value="1" @checked(old('allow_charge_type_crediario', $user->allow_charge_type_crediario ?? true)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                            </label>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-5 border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                        <button type="submit" class="btn-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium">
                            <x-profile.svg-icon name="action-save" class="h-5 w-5" />
                            Salvar meios de cobrança
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 7. Régua de cobranças --}}
        <div x-show="tab === 'regua-cobrancas'" x-cloak class="space-y-6">
            <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 pb-4 pt-6">
                    <h2 class="text-base font-semibold text-neutral-950">Régua de cobranças</h2>
                    <p class="mt-1 text-sm text-slate-600">Defina as mensagens de recuperação e a sequência de disparos para inadimplência.</p>
                </div>
                <form method="post" action="{{ route('profile.integracoes.update') }}" class="flex flex-col">
                    @csrf
                    @method('patch')
                    <input type="hidden" name="return_tab" value="regua-cobrancas">
                    <div class="space-y-4 px-6 py-5">
                        <div>
                            <label class="block text-sm font-medium text-slate-700" for="collection_sequence">Sequência de disparos</label>
                            <select id="collection_sequence" name="collection_sequence" class="app-input-focus mt-1 block w-full max-w-sm rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none">
                                <option value="agressiva" @selected(old('collection_sequence', $user->collection_sequence ?? 'moderada') === 'agressiva')>Agressiva</option>
                                <option value="moderada" @selected(old('collection_sequence', $user->collection_sequence ?? 'moderada') === 'moderada')>Moderada</option>
                                <option value="amigavel" @selected(old('collection_sequence', $user->collection_sequence ?? 'moderada') === 'amigavel')>Amigável</option>
                            </select>
                        </div>
                        <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-xs text-blue-900">
                            O sistema já cria mensagens padrão e vincula automaticamente cada lembrete à fatura por meio do campo <code class="rounded bg-blue-100 px-1">{link_fatura}</code>.
                            Você pode editar os textos abaixo quando quiser.
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700" for="collection_message_1">Mensagem 1 (primeiro contato)</label>
                            <textarea id="collection_message_1" name="collection_message_1" rows="3" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none">{{ old('collection_message_1', $user->collection_message_1) }}</textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700" for="collection_message_2">Mensagem 2 — lembrete</label>
                            <textarea id="collection_message_2" name="collection_message_2" rows="3" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none">{{ old('collection_message_2', $user->collection_message_2) }}</textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700" for="collection_message_3">Mensagem 3 (última tentativa)</label>
                            <textarea id="collection_message_3" name="collection_message_3" rows="3" class="app-input-focus mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:outline-none">{{ old('collection_message_3', $user->collection_message_3) }}</textarea>
                        </div>
                        <p class="text-xs text-slate-500">Nas mensagens pode usar: <code class="rounded bg-slate-100 px-1">{cliente}</code>, <code class="rounded bg-slate-100 px-1">{valor}</code>, <code class="rounded bg-slate-100 px-1">{vencimento}</code>, <code class="rounded bg-slate-100 px-1">{empresa}</code>, <code class="rounded bg-slate-100 px-1">{empresa_cnpj}</code>, <code class="rounded bg-slate-100 px-1">{empresa_endereco}</code>, <code class="rounded bg-slate-100 px-1">{empresa_cidade_uf}</code>, <code class="rounded bg-slate-100 px-1">{forma_pagamento}</code>, <code class="rounded bg-slate-100 px-1">{link_fatura}</code>.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-5 border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                        <button type="submit" class="btn-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium">
                            <x-profile.svg-icon name="action-save" class="h-5 w-5" />
                            Salvar régua de cobranças
                        </button>
                        <button
                            type="submit"
                            name="restore_collection_defaults"
                            value="1"
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Restaurar textos padrão do fluxo
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 8. Canais de notificação --}}
        <div x-show="tab === 'canais-notificacao'" x-cloak class="space-y-6">
            <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 pb-4 pt-6">
                    <h2 class="text-base font-semibold text-neutral-950">Canais de notificação</h2>
                    <p class="mt-1 text-sm text-slate-600">Escolha por onde enviar cobranças e lembretes da régua. Só os canais marcados serão utilizados (manual «Reenviar» e envio automático horário).</p>
                </div>
                <form method="post" action="{{ route('profile.integracoes.update') }}" class="flex flex-col">
                    @csrf
                    @method('patch')
                    <input type="hidden" name="return_tab" value="canais-notificacao">
                    <div class="space-y-4 px-6 py-5">
                        <input type="hidden" name="notify_charge_whatsapp" value="0">
                        <label class="flex flex-col gap-1 rounded-xl border border-slate-200 px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                            <span>
                                <span class="font-medium text-slate-800">WhatsApp</span>
                                <span class="mt-0.5 block text-xs text-slate-500">Requer sessão ligada na aba Integrações e telefone do cliente.</span>
                            </span>
                            <input type="checkbox" name="notify_charge_whatsapp" value="1" @checked(old('notify_charge_whatsapp', $user->notify_charge_whatsapp)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                        </label>

                        <input type="hidden" name="notify_charge_sms" value="0">
                        <label class="flex flex-col gap-1 rounded-xl border border-slate-200 px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                            <span>
                                <span class="font-medium text-slate-800">SMS (SMSMarket)</span>
                                <span class="mt-0.5 block text-xs text-slate-500">Requer API Key na aba Integrações e telefone do cliente.</span>
                            </span>
                            <input type="checkbox" name="notify_charge_sms" value="1" @checked(old('notify_charge_sms', $user->notify_charge_sms)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                        </label>

                        <input type="hidden" name="notify_charge_email" value="0">
                        <label class="flex flex-col gap-1 rounded-xl border border-slate-200 px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                            <span>
                                <span class="font-medium text-slate-800">E-mail (SMTP)</span>
                                <span class="mt-0.5 block text-xs text-slate-500">Requer SMTP completo na aba Integrações e e-mail do cliente.</span>
                            </span>
                            <input type="checkbox" name="notify_charge_email" value="1" @checked(old('notify_charge_email', $user->notify_charge_email)) class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]">
                        </label>
                    </div>
                    <div class="flex flex-wrap items-center gap-5 border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                        <button type="submit" class="btn-brand-glow inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium">
                            <x-profile.svg-icon name="action-save" class="h-5 w-5" />
                            Salvar canais
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if ($user->isSuperAdmin())
            @include('profile.partials.split-pagamento-tab', ['user' => $user, 'splitTab' => $splitTab])
        @endif

        {{-- 9. Logs de notificações --}}
        <div x-show="tab === 'logs'" x-cloak class="space-y-6">
            <div class="flex flex-col overflow-hidden rounded-2xl border border-blue-200/70 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 pb-4 pt-6">
                    <h2 class="text-base font-semibold text-neutral-950">Logs de notificações</h2>
                    <p class="mt-1 text-sm text-slate-600">Histórico de envios de cobrança e recuperação (WhatsApp, SMS e e-mail). Inclui régua automática e reenvios manuais.</p>
                </div>
                <div class="px-6 py-5">
                    @if ($notificationLogs->isEmpty())
                        <p class="text-sm text-slate-500">Ainda não há registos. Quando o agendador ou um reenvio manual enviar mensagens, os resultados aparecem aqui.</p>
                    @else
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
                                    <tr>
                                        <th class="px-4 py-2">Data</th>
                                        <th class="px-4 py-2">Canal</th>
                                        <th class="px-4 py-2">Origem</th>
                                        <th class="px-4 py-2">Etapa</th>
                                        <th class="px-4 py-2">Cliente</th>
                                        <th class="px-4 py-2">Cobrança</th>
                                        <th class="px-4 py-2">Estado</th>
                                        <th class="px-4 py-2">Detalhe</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($notificationLogs as $log)
                                        <tr
                                            @class([
                                                'bg-white' => $log->success,
                                                'bg-red-50/50' => ! $log->success,
                                            ])
                                        >
                                            <td class="whitespace-nowrap px-4 py-2 text-slate-800">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                            <td class="px-4 py-2 text-slate-700">{{ $log->channelLabel() }}</td>
                                            <td class="px-4 py-2 text-slate-700">{{ $log->sourceLabel() }}</td>
                                            <td class="px-4 py-2 text-slate-600">{{ $log->stage + 1 }}/3</td>
                                            <td class="max-w-[140px] truncate px-4 py-2 text-slate-700" title="{{ $log->client?->name }}">{{ $log->client?->name ?? '—' }}</td>
                                            <td class="whitespace-nowrap px-4 py-2 text-slate-600">
                                                @if ($log->charge)
                                                    #{{ $log->charge->id }} · {{ number_format((float) $log->charge->amount, 2, ',', '.') }}
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td class="px-4 py-2">
                                                @if ($log->success)
                                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">OK</span>
                                                @else
                                                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">Falha</span>
                                                @endif
                                            </td>
                                            <td class="max-w-xs px-4 py-2 text-xs text-slate-600" title="{{ $log->error_message ?? $log->body_preview }}">
                                                @if ($log->error_message)
                                                    <span class="text-red-800">{{ \Illuminate\Support\Str::limit($log->error_message, 120) }}</span>
                                                @else
                                                    {{ \Illuminate\Support\Str::limit($log->body_preview ?? '', 80) }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">
                            {{ $notificationLogs->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- 10. Zona de perigo --}}
        <div x-show="tab === 'perigo'" x-cloak class="space-y-6">
            <div class="flex flex-col overflow-hidden rounded-2xl border border-red-200 bg-red-50/40 shadow-sm">
                <div class="border-b border-red-200/60 px-6 pb-4 pt-6">
                    <h2 class="text-base font-semibold text-red-900">Zona de perigo</h2>
                    <p class="mt-1 text-sm text-red-800/90">Ações irreversíveis ou que afetam o acesso à conta.</p>
                </div>

                <div class="flex flex-wrap items-center gap-6 border-t border-red-200/50 bg-red-50/80 px-6 py-4">
                    <x-danger-button
                        x-data=""
                        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                        class="inline-flex items-center gap-2"
                    >
                        <x-profile.svg-icon name="action-warning" class="h-5 w-5" />
                        Excluir conta
                    </x-danger-button>

                    <form method="post" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="btn-outline-brand-glow inline-flex items-center gap-2 rounded-lg border-red-200 px-4 py-2.5 text-sm font-medium text-red-800 hover:bg-red-50">
                            <x-profile.svg-icon name="action-logout" class="h-5 w-5" />
                            Logout
                        </button>
                    </form>
                </div>
            </div>

            <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
                <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
                    @csrf
                    @method('delete')

                    <h2 class="text-lg font-medium text-gray-900">Excluir conta permanentemente?</h2>
                    <p class="mt-1 text-sm text-gray-600">
                        Todos os dados associados serão removidos. Digite sua senha para confirmar.
                    </p>

                    <div class="mt-6">
                        <x-input-label for="password" value="Senha" class="sr-only" />
                        <x-text-input id="password" name="password" type="password" class="mt-1 block w-3/4" placeholder="Senha" />
                        <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex flex-wrap justify-end gap-5">
                        <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
                        <x-danger-button>Excluir conta</x-danger-button>
                    </div>
                </form>
            </x-modal>
        </div>

        <div class="mt-4 rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-slate-600">Rodapé da conta: encerre sua sessão com segurança.</p>
                <button
                    type="button"
                    @click="logoutOpen = true"
                    class="btn-outline-brand-glow inline-flex items-center gap-2 rounded-lg border-red-200 px-4 py-2.5 text-sm font-medium text-red-800 hover:bg-red-50"
                >
                    <x-profile.svg-icon name="action-logout" class="h-5 w-5" />
                    Encerrar sessão
                </button>
            </div>
        </div>
    </div>
</x-app-layout>
