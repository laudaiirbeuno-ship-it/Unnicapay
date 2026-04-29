@php
    $isAdminRevenda = auth()->check() && auth()->user()->isAdminRevenda();

    /** Alinhado ao restante do painel: fundo claro, item ativo com barra brand + fundo suave */
    $navLink = function (string $routePattern): string {
        $active = request()->routeIs($routePattern);

        return $active
            ? 'nav-link-active border-l-[3px] border-[var(--brand)] bg-blue-50/90 text-slate-900 shadow-sm'
            : 'border-l-[3px] border-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900';
    };

    $navRow = 'group flex items-center gap-3 rounded-r-md py-2.5 pl-2.5 pr-3 text-[0.8rem] font-medium transition duration-150';
    $navLinkSecondary = 'border-l-[3px] border-transparent text-slate-600 hover:border-slate-200 hover:bg-slate-100 hover:text-slate-900';
@endphp
<aside>
    <div
        class="app-sidebar-bg fixed inset-y-0 left-0 z-40 flex h-screen min-h-screen flex-col border-r border-slate-200/90 bg-white shadow-sm"
        style="width: 16rem;"
        x-data="{
            q: '',
            showItem(label) {
                const s = this.q.trim().toLowerCase();
                if (!s) return true;
                return label.toLowerCase().includes(s);
            },
            showSection(labels) {
                const s = this.q.trim().toLowerCase();
                if (!s) return true;
                return labels.some((l) => l.toLowerCase().includes(s));
            },
        }"
    >
        <div class="flex min-h-[5rem] shrink-0 items-center overflow-hidden border-b border-slate-200/90 bg-white px-3 py-3.5">
            <a href="{{ $isAdminRevenda ? route('comerciante.index') : route('dashboard') }}" class="flex min-h-0 w-full min-w-0 items-center justify-start">
                <img
                    src="{{ asset('images/' . rawurlencode('Logo UnnicaPay com escudo e checkmark.png')) }}"
                    width="440"
                    height="154"
                    alt="Unnicapay"
                    class="sidebar-logo block max-h-[3.75rem] w-auto max-w-full origin-left object-contain object-left sm:max-h-[4rem]"
                    decoding="async"
                />
            </a>
        </div>

        <div class="shrink-0 border-b border-slate-200/90 bg-white px-3 py-3">
            <label for="sidebar-nav-search" class="sr-only">Buscar no menu</label>
            <div
                class="sidebar-search-wrap flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50/90 px-3 py-2 transition focus-within:border-[var(--brand)] focus-within:bg-white focus-within:ring-1 focus-within:ring-[color-mix(in_srgb,var(--brand)_25%,transparent)]"
            >
                <svg class="shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input
                    id="sidebar-nav-search"
                    type="search"
                    x-model="q"
                    autocomplete="off"
                    placeholder="Buscar no menu…"
                    class="min-w-0 flex-1 border-0 bg-transparent py-0.5 text-sm font-medium text-slate-800 placeholder:text-slate-400 outline-none ring-0"
                />
            </div>
        </div>

        <nav class="sidebar-nav-scroll flex-1 space-y-4 overflow-y-auto overflow-x-hidden overscroll-contain px-2 py-4 [-webkit-overflow-scrolling:touch]">
            {{-- 1. Visão geral --}}
            <div class="space-y-0.5" x-show="showSection({{ json_encode($isAdminRevenda ? ['Comerciantes'] : ['Dashboard']) }})">
                <p class="sidebar-nav-section-title mb-1.5 px-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Visão geral</p>
                @unless ($isAdminRevenda)
                <a
                    href="{{ route('dashboard') }}"
                    x-show="showItem('Dashboard')"
                    class="{{ $navLink('dashboard') }} {{ $navRow }}"
                >
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                    </span>
                    Dashboard
                </a>
                @endunless
            </div>

            @unless ($isAdminRevenda)
            {{-- 2. Financeiro (controle de dinheiro) — separado de Cobranças --}}
            <div class="space-y-0.5" x-show="showSection(['Contas a receber', 'Contas a pagar', 'Minhas notas fiscais', 'Transações', 'Histórico de saques'])">
                <p class="sidebar-nav-section-title mb-1.5 px-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Financeiro</p>
                <a href="{{ route('contas-receber.index') }}" x-show="showItem('Contas a receber')" class="{{ $navLink('contas-receber.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    Contas a receber
                </a>
                <a href="{{ route('contas-pagar.index') }}" x-show="showItem('Contas a pagar')" class="{{ $navLink('contas-pagar.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-1a2 2 0 00-2-2H9a2 2 0 00-2 2v1z"/></svg>
                    </span>
                    Contas a pagar
                </a>
                <a href="{{ route('notas-fiscais.index') }}" x-show="showItem('Minhas notas fiscais')" class="{{ $navLink('notas-fiscais.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    Minhas notas fiscais
                </a>
                @if (auth()->user()->canOperateOwnFinancialWallet())
                    <a href="{{ route('transacoes.index') }}" x-show="showItem('Transações')" class="{{ $navLink('transacoes.*') }} {{ $navRow }}">
                        <span class="nav-icon-wrapper">
                            <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                        </span>
                        Transações
                    </a>
                    <a href="{{ route('saques.index') }}" x-show="showItem('Histórico de saques')" class="{{ $navLink('saques.*') }} {{ $navRow }}">
                        <span class="nav-icon-wrapper">
                            <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        </span>
                        Histórico de saques
                    </a>
                @endif
            </div>

            {{-- 3. Cobranças — gera receita (assinatura, parcelado, carnê) --}}
            <div class="space-y-0.5 rounded-lg border border-slate-200 bg-slate-50/70 py-2" x-show="showSection(['Cobranças', 'Assinaturas', 'Parcelamentos', 'Carnês', 'Inadimplência', 'Negativar clientes'])">
                <p class="sidebar-nav-section-title mb-0.5 px-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Cobranças</p>
                <a href="{{ route('cobrancas.index') }}" x-show="showItem('Cobranças')" class="{{ $navLink('cobrancas.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    Cobranças
                </a>
                <a href="{{ route('assinaturas.index') }}" x-show="showItem('Assinaturas')" class="{{ $navLink('assinaturas.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    </span>
                    Assinaturas
                </a>
                <a href="{{ route('parcelamento.index') }}" x-show="showItem('Parcelamentos')" class="{{ $navLink('parcelamento.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                    Parcelamentos
                </a>
                <a href="{{ route('carnes.index') }}" x-show="showItem('Carnês')" class="{{ $navLink('carnes.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    Carnês
                </a>
                <a href="{{ route('inadimplencias.index') }}" x-show="showItem('Inadimplência')" class="{{ $navLink('inadimplencias.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </span>
                    Inadimplência
                </a>
                <a href="{{ route('clientes.negativar.index') }}" x-show="showItem('Negativar clientes')" class="{{ $navLink('clientes.negativar.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18.364 5.636M12 9v2m0 4h.01"/></svg>
                    </span>
                    Negativar clientes
                </a>
            </div>

            {{-- 4. Clientes --}}
            <div class="space-y-0.5" x-show="showSection(['Lista de clientes', 'Cadastro de clientes', 'Histórico por clientes'])">
                <p class="sidebar-nav-section-title mb-1.5 px-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Clientes</p>
                <a href="{{ route('clientes.lista') }}" x-show="showItem('Lista de clientes')" class="{{ $navLink('clientes.lista') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    Lista de clientes
                </a>
                <a href="{{ route('clientes.index', ['novo' => '1']) }}" x-show="showItem('Cadastro de clientes')" class="{{ $navLink('clientes.index') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    </span>
                    Cadastro de clientes
                </a>
                <a href="{{ route('clientes.historico-por-clientes') }}" x-show="showItem('Histórico por clientes')" class="{{ $navLink('clientes.historico-por-clientes') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                    </span>
                    Histórico por clientes
                </a>
            </div>

            @if (auth()->user()->isSuperAdmin())
            {{-- 5. Split & comerciantes — diferencial (superadmin) --}}
            <div class="space-y-0.5 rounded-lg border border-slate-200 bg-slate-50/70 py-2" x-show="showSection(['Métricas de Split', 'Comerciantes', 'Configurar split'])">
                <p class="sidebar-nav-section-title mb-0.5 px-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Comerciantes (split)</p>
                <a href="{{ route('split.index') }}" x-show="showItem('Métricas de Split')" class="{{ $navLink('split.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    Métricas de split
                </a>
                <a href="{{ route('profile.edit', ['tab' => 'split-pagamento']) }}" x-show="showItem('Configurar split')" class="{{ $navLinkSecondary }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    Configurar split
                </a>
                <a href="{{ route('comerciante.index') }}" x-show="showItem('Comerciantes')" class="{{ $navLink('comerciante.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </span>
                    Comerciantes
                </a>
            </div>
            @endif
            @endunless

            @if ($isAdminRevenda)
            <div class="space-y-0.5" x-show="showSection(['Transações', 'Histórico de saques', 'Financeiro da rede'])">
                <p class="sidebar-nav-section-title mb-1.5 px-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Carteira e rede</p>
                <a href="{{ route('transacoes.index') }}" x-show="showItem('Transações')" class="{{ $navLink('transacoes.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                    </span>
                    Transações
                </a>
                <a href="{{ route('saques.index') }}" x-show="showItem('Histórico de saques')" class="{{ $navLink('saques.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    </span>
                    Histórico de saques
                </a>
                <a href="{{ route('financeiro.rede') }}" x-show="showItem('Financeiro da rede')" class="{{ $navLink('financeiro.rede') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3M7 12l3 3 3-3M7 12h10"/></svg>
                    </span>
                    Financeiro da rede
                </a>
            </div>
            @endif

            @unless ($isAdminRevenda)
            {{-- 6. Comercial --}}
            <div class="space-y-0.5" x-show="showSection(['Orçamentos', 'Novo contrato', 'Meus planos', 'Meus produtos', 'Meus serviços'])">
                <p class="sidebar-nav-section-title mb-1.5 px-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Comercial</p>
                <a href="{{ route('orcamentos.index') }}" x-show="showItem('Orçamentos')" class="{{ $navLink('orcamentos.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    Orçamentos
                </a>
                <a href="{{ route('contratos.novo') }}" x-show="showItem('Novo contrato')" class="{{ $navLink('contratos.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10m-11 8h12a2 2 0 002-2V7a2 2 0 00-2-2H6a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </span>
                    Novo contrato
                </a>
                <a href="{{ route('meus-planos.index') }}" x-show="showItem('Meus planos')" class="{{ $navLink('meus-planos.index') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                    Meus planos
                </a>
                <a href="{{ route('meus-produtos.index') }}" x-show="showItem('Meus produtos')" class="{{ $navLink('meus-produtos.index') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </span>
                    Meus produtos
                </a>
                <a href="{{ route('meus-servicos.index') }}" x-show="showItem('Meus serviços')" class="{{ $navLink('meus-servicos.index') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    Meus serviços
                </a>
            </div>

            {{-- 7. Relatórios --}}
            <div class="space-y-0.5" x-show="showSection(['Relatórios financeiros', 'Relatórios de cobrança', 'Relatórios de performance', 'Central de relatórios'])">
                <p class="sidebar-nav-section-title mb-1.5 px-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Relatórios</p>
                <a href="{{ route('relatorios.index') }}" x-show="showItem('Central de relatórios')" class="{{ $navLink('relatorios.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    Central de relatórios
                </a>
            </div>
            @endunless

            @if (auth()->user()->isSuperAdmin())
            {{-- 8. Plataforma (admin) --}}
            <div class="space-y-0.5" x-show="showSection(['Plataforma financeira', 'Aprovar saques', 'Configurações da plataforma'])">
                <p class="sidebar-nav-section-title mb-1.5 px-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Plataforma</p>
                <a href="{{ route('financeiro.plataforma') }}" x-show="showItem('Plataforma financeira')" class="{{ $navLink('financeiro.plataforma') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    </span>
                    Plataforma financeira
                </a>
                <a href="{{ route('financeiro.saques-aprovacao.index') }}" x-show="showItem('Aprovar saques')" class="{{ $navLink('financeiro.saques-aprovacao.*') }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    Aprovação de saques
                </a>
                <a href="{{ route('financeiro.plataforma') }}#ajustes" x-show="showItem('Configurações da plataforma')" class="{{ $navLinkSecondary }} {{ $navRow }}">
                    <span class="nav-icon-wrapper">
                        <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    Configurações gerais
                </a>
            </div>
            @endif

        </nav>

        <div class="mt-auto shrink-0 border-t border-slate-200/90 bg-white p-4">
            <a
                href="{{ route('profile.edit') }}"
                class="{{ $navLink('profile.edit') }} {{ $navRow }} w-full"
            >
                <span class="nav-icon-wrapper">
                    <svg class="shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </span>
                Meu perfil
            </a>
        </div>
    </div>
</aside>
