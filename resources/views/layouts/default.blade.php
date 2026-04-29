<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            $layoutTitle = config('app.name', 'Laravel');
            $layoutMetaDescription = '';
            if (auth()->check()) {
                $u = auth()->user();
                if (filled($u->seo_title)) {
                    $layoutTitle = $u->seo_title;
                } elseif (filled($u->white_label_name)) {
                    $layoutTitle = $u->white_label_name;
                }
                $layoutMetaDescription = (string) ($u->seo_description ?? '');
            }
        @endphp
        <title>{{ $layoutTitle }}</title>
        @if ($layoutMetaDescription !== '')
            <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($layoutMetaDescription), 512) }}">
        @endif
        @auth
            @if (auth()->user()->favicon_path)
                <link rel="icon" href="{{ asset('storage/'.auth()->user()->favicon_path) }}" sizes="any">
            @endif
        @endauth

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @php
            $vThemeCss = file_exists(public_path('css/theme.css')) ? filemtime(public_path('css/theme.css')) : time();
            $vCustomCss = file_exists(public_path('css/custom.css')) ? filemtime(public_path('css/custom.css')) : time();
        @endphp
        <link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ $vThemeCss }}">
        <link rel="stylesheet" href="{{ asset('css/custom.css') }}?v={{ $vCustomCss }}">
        <script src="https://unpkg.com/imask"></script>
        <script src="{{ asset('js/app.js') }}" defer></script>
        <script src="{{ asset('js/notifications.js') }}" defer></script>
        <script src="{{ asset('js/sounds.js') }}" defer></script>
    </head>
    @php
        $brandCss = '#1D4ED8';
        if (auth()->check()) {
            $c = auth()->user()->accent_color;
            if (is_string($c) && preg_match('/^#[0-9A-Fa-f]{6}$/', $c)) {
                $brandCss = $c;
            }
        }
    @endphp
    @php
        $uiTheme = auth()->check() ? ((auth()->user()->ui_theme ?? 'light') === 'black' ? 'black' : 'light') : 'light';
    @endphp
    <body class="font-sans antialiased bg-blue-50/40 {{ $uiTheme === 'black' ? 'theme-black' : '' }}" style="--brand: {{ $brandCss }};" x-data="{ footerModal: null }">
        @include('layouts.navigation')

        <div class="flex min-h-screen min-w-0 flex-col bg-blue-50/30" style="margin-left: 16rem;">
            <header class="sticky top-0 z-30 shrink-0 border-b border-blue-200/70 bg-gradient-to-r from-white via-blue-50/40 to-white shadow-sm backdrop-blur-sm">
                @php
                    $headerAvatarInitials = 'U';
                    $headerGreeting = 'Olá';
                    $headerGreetingEmoji = '👋';
                    $headerGreetingName = '';
                    $headerFmtBrl = static fn (float|string|int|null $v): string => 'R$ ' . number_format((float) $v, 2, ',', '.');
                    $headerSaldoDisponivel = 0.0;
                    $headerAReceber = 0.0;
                    $headerAPagar = 0.0;
                    $headerEntradaMes = 0.0;
                    $headerSaidaMes = 0.0;
                    $headerClientes = 0;
                    $headerCobrancasAbertas = 0;
                    $headerMovMes = 0;
                    $headerToolbarPills = [];
                    if (auth()->check()) {
                        $u = auth()->user();
                        $headerAvatarInitials = collect(preg_split('/\s+/', trim($u->name ?? ''), -1, PREG_SPLIT_NO_EMPTY))
                            ->take(2)
                            ->map(fn ($s) => mb_strtoupper(mb_substr($s, 0, 1)))
                            ->implode('');
                        if ($headerAvatarInitials === '') {
                            $headerAvatarInitials = 'U';
                        }
                        $fullName = trim((string) ($u->name ?? ''));
                        $headerGreetingName = $fullName !== ''
                            ? (preg_split('/\s+/', $fullName, 2)[0] ?? $fullName)
                            : 'Utilizador';
                        $hour = (int) now()->timezone(config('app.timezone'))->format('G');
                        if ($hour >= 5 && $hour < 12) {
                            $headerGreeting = 'Bom dia';
                            $headerGreetingEmoji = '☀️';
                        } elseif ($hour >= 12 && $hour < 18) {
                            $headerGreeting = 'Boa tarde';
                            $headerGreetingEmoji = '🌤️';
                        } else {
                            $headerGreeting = 'Boa noite';
                            $headerGreetingEmoji = '🌙';
                        }

                        $uid = $u->id;
                        $recebidoPago = (float) \App\Models\ContaReceber::query()->where('user_id', $uid)->where('status', \App\Models\ContaReceber::STATUS_PAGO)->sum('valor');
                        $pagoContas = (float) \App\Models\ContaPagar::query()->where('user_id', $uid)->where('status', \App\Models\ContaPagar::STATUS_PAGO)->sum('valor');
                        $headerSaldoDisponivel = $recebidoPago - $pagoContas;
                        $headerAReceber = (float) \App\Models\ContaReceber::query()
                            ->where('user_id', $uid)
                            ->whereIn('status', [\App\Models\ContaReceber::STATUS_PENDENTE, \App\Models\ContaReceber::STATUS_VENCIDO])
                            ->sum('valor');
                        $headerAPagar = (float) \App\Models\ContaPagar::query()
                            ->where('user_id', $uid)
                            ->whereIn('status', [\App\Models\ContaPagar::STATUS_PENDENTE, \App\Models\ContaPagar::STATUS_VENCIDO])
                            ->sum('valor');
                        $inicioMes = now()->timezone(config('app.timezone'))->startOfMonth();
                        $fimMes = now()->timezone(config('app.timezone'))->endOfMonth();
                        $headerEntradaMes = (float) \App\Models\Transacao::query()
                            ->where('user_id', $uid)
                            ->where('tipo', \App\Models\Transacao::TIPO_ENTRADA)
                            ->where('status', \App\Models\Transacao::STATUS_CONCLUIDA)
                            ->whereBetween('ocorrido_em', [$inicioMes, $fimMes])
                            ->sum('valor');
                        $headerSaidaMes = (float) \App\Models\Transacao::query()
                            ->where('user_id', $uid)
                            ->where('tipo', \App\Models\Transacao::TIPO_SAIDA)
                            ->where('status', \App\Models\Transacao::STATUS_CONCLUIDA)
                            ->whereBetween('ocorrido_em', [$inicioMes, $fimMes])
                            ->sum('valor');

                        $headerClientes = (int) \App\Models\Client::query()->where('user_id', $uid)->count();
                        $headerCobrancasAbertas = (int) \App\Models\Charge::query()
                            ->where('user_id', $uid)
                            ->whereIn('status', [\App\Models\Charge::STATUS_PENDENTE, \App\Models\Charge::STATUS_VENCIDO])
                            ->count();
                        $headerMovMes = (int) \App\Models\Transacao::query()
                            ->where('user_id', $uid)
                            ->where('status', \App\Models\Transacao::STATUS_CONCLUIDA)
                            ->whereBetween('ocorrido_em', [$inicioMes, $fimMes])
                            ->count();

                        $headerToolbarPills = [
                            ['label' => 'Saldo', 'value' => $headerFmtBrl($headerSaldoDisponivel), 'valueClass' => 'app-text-brand'],
                            ['label' => 'Receber', 'value' => $headerFmtBrl($headerAReceber), 'valueClass' => ''],
                            ['label' => 'Pagar', 'value' => $headerFmtBrl($headerAPagar), 'valueClass' => ''],
                            ['label' => 'Entr. mês', 'value' => $headerFmtBrl($headerEntradaMes), 'valueClass' => ''],
                            ['label' => 'Saíd. mês', 'value' => $headerFmtBrl($headerSaidaMes), 'valueClass' => ''],
                            ['label' => 'Clientes', 'value' => number_format($headerClientes, 0, ',', '.'), 'valueClass' => ''],
                            ['label' => 'Cob. abertas', 'value' => number_format($headerCobrancasAbertas, 0, ',', '.'), 'valueClass' => ''],
                            ['label' => 'Mov. mês', 'value' => number_format($headerMovMes, 0, ',', '.'), 'valueClass' => ''],
                        ];
                    }
                @endphp
                @auth
                    <div class="flex h-14 flex-nowrap items-center gap-3 px-4 sm:gap-4 sm:px-6">
                        <div class="flex min-w-0 flex-1 flex-nowrap items-center gap-3 overflow-hidden">
                            <span class="app-header-mark-bar hidden h-9 w-1 shrink-0 rounded-full sm:block" aria-hidden="true"></span>
                            <p class="shrink-0 whitespace-nowrap text-sm font-semibold tracking-tight text-neutral-950 sm:text-[0.95rem]">
                                <span class="mr-1.5 inline-block" aria-hidden="true">{{ $headerGreetingEmoji }}</span>{{ $headerGreeting }}, {{ $headerGreetingName }}
                            </p>
                            <span class="app-header-toolbar-sep shrink-0" aria-hidden="true"></span>
                            <div class="app-header-toolbar-marquee min-w-0 flex-1" aria-label="Resumo financeiro">
                                <div class="app-header-toolbar-marquee__track">
                                    @foreach ([false, true] as $marqueeDup)
                                        <div class="app-header-toolbar-marquee__segment" @if ($marqueeDup) aria-hidden="true" @endif>
                                            @foreach ($headerToolbarPills as $pill)
                                                <div class="app-header-stat-pill shrink-0">
                                                    <span class="app-header-stat-pill__label">{{ $pill['label'] }}</span>
                                                    <span class="text-slate-300" aria-hidden="true">·</span>
                                                    <span class="app-header-stat-pill__value {{ $pill['valueClass'] }}">{{ $pill['value'] }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <span class="app-header-toolbar-sep shrink-0" aria-hidden="true"></span>
                        <a
                            href="{{ route('cobrancas.create') }}"
                            class="btn-outline-brand-glow shrink-0 whitespace-nowrap rounded-xl px-3 py-1.5 text-xs font-semibold sm:text-sm"
                        >Nova cobrança</a>
                        <a
                            href="{{ route('assinaturas.index') }}"
                            class="btn-brand-glow shrink-0 whitespace-nowrap rounded-xl px-3 py-1.5 text-xs font-semibold sm:text-sm"
                        >Nova assinatura</a>
                        <div x-data="{ open: false }" class="relative">
                            <button
                                type="button"
                                @click="open = !open"
                                class="app-header-icon-btn shrink-0 relative"
                                aria-label="Notificações"
                                title="Notificações"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.082A2.02 2.02 0 0018 14.618V13a4 4 0 00-4-4H8a4 4 0 00-4 4v1.618a2.02 2.02 0 001.403 1.764 23.85 23.85 0 004.994 1.698M18 12V9a6 6 0 10-12 0v3" />
                                </svg>
                                @if(auth()->user()->unreadNotifications->count() > 0)
                                    <span class="absolute top-0 right-0 block h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                                @endif
                            </button>

                            <div
                                x-show="open"
                                @click.away="open = false"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-75"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="absolute right-0 mt-2 w-80 origin-top-right rounded-xl bg-white py-2 shadow-xl ring-1 ring-black ring-opacity-5 focus:outline-none z-50"
                                style="display: none;"
                            >
                                <div class="px-4 py-2 border-b border-gray-100 flex justify-between items-center">
                                    <h3 class="text-sm font-bold text-gray-900">Notificações</h3>
                                    @if(auth()->user()->unreadNotifications->count() > 0)
                                        <a href="{{ route('notifications.markAsRead') }}" class="text-xs text-blue-600 hover:underline">Marcar todas como lidas</a>
                                    @endif
                                </div>
                                <div class="max-h-96 overflow-y-auto" x-init="
                                    @if(auth()->user()->unreadNotifications->count() > 0)
                                        @php
                                            $lastNotif = auth()->user()->unreadNotifications->first();
                                            $type = $lastNotif->data['type'] ?? 'info';
                                        @endphp
                                        if (window.Unnicapay && window.Unnicapay.notify) {
                                            // This will trigger the sound via notifications.js
                                            @if($type === 'invoice_paid')
                                                window.Unnicapay.playSound('cash_register', 1.0);
                                            @else
                                                window.Unnicapay.playSound('notification', 0.6);
                                            @endif
                                        }
                                    @endif
                                ">
                                    @forelse(auth()->user()->notifications->take(10) as $notification)
                                        <div class="px-4 py-3 hover:bg-gray-50 transition border-b border-gray-50 {{ $notification->read_at ? 'opacity-60' : '' }}">
                                            <div class="flex items-start gap-3">
                                                <div class="mt-1">
                                                    @switch($notification->data['type'] ?? '')
                                                        @case('charge_created')
                                                            <div class="p-1.5 bg-blue-50 text-blue-600 rounded-lg">
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                            </div>
                                                            @break
                                                        @case('invoice_paid')
                                                            <div class="p-1.5 bg-emerald-50 text-emerald-600 rounded-lg">
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                            </div>
                                                            @break
                                                        @case('client_created')
                                                            <div class="p-1.5 bg-purple-50 text-purple-600 rounded-lg">
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                                            </div>
                                                            @break
                                                        @case('merchant_created')
                                                            <div class="p-1.5 bg-orange-50 text-orange-600 rounded-lg">
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                                            </div>
                                                            @break
                                                        @case('subscription_created')
                                                        @case('subscription_updated')
                                                            <div class="p-1.5 bg-indigo-50 text-indigo-600 rounded-lg">
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                                            </div>
                                                            @break
                                                        @case('withdrawal_requested')
                                                        @case('withdrawal_updated')
                                                            <div class="p-1.5 bg-rose-50 text-rose-600 rounded-lg">
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-1a2 2 0 00-2-2H9a2 2 0 00-2 2v1z"/></svg>
                                                            </div>
                                                            @break
                                                        @case('product_created')
                                                            <div class="p-1.5 bg-cyan-50 text-cyan-600 rounded-lg">
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                                            </div>
                                                            @break
                                                        @case('split_received')
                                                            <div class="p-1.5 bg-amber-50 text-amber-600 rounded-lg">
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                            </div>
                                                            @break
                                                        @default
                                                            <div class="p-1.5 bg-gray-50 text-gray-600 rounded-lg">
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                            </div>
                                                    @endswitch
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-sm font-bold text-gray-900 truncate">
                                                        {{ $notification->data['title'] ?? 'Notificação' }}
                                                    </p>
                                                    <p class="text-xs text-gray-600 line-clamp-2 mt-0.5">
                                                        {{ $notification->data['message'] ?? '' }}
                                                    </p>
                                                    <p class="text-[10px] text-gray-400 mt-1">
                                                        {{ $notification->created_at->diffForHumans() }}
                                                    </p>
                                                </div>
                                            </div>
                                            @if($notification->data['link'] ?? null)
                                                <a href="{{ $notification->data['link'] }}" class="absolute inset-0"></a>
                                            @endif
                                        </div>
                                    @empty
                                        <div class="px-4 py-8 text-center">
                                            <p class="text-sm text-gray-500">Nenhuma notificação por enquanto.</p>
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                        <a
                            href="{{ route('profile.edit') }}"
                            class="app-avatar-ring flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-semibold transition"
                            title="{{ __('Profile') }}"
                        >{{ $headerAvatarInitials }}</a>
                    </div>
                @endauth
            </header>

            <main class="min-w-0 w-full flex-1">
                {{ $slot }}
            </main>

            <footer class="shrink-0 border-t border-blue-200/60 bg-white px-6 py-3">
                <div class="mx-auto flex max-w-[1400px] flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-2 whitespace-nowrap">
                        <p class="text-[10px] font-semibold text-slate-800">
                            UnnicaPay – Pagamentos e gestão inteligente
                        </p>
                        <span class="text-slate-300">|</span>
                        <p class="text-[9px] text-slate-500">
                            © {{ date('Y') }} Todos os direitos reservados.
                        </p>
                    </div>
                    
                    <div class="flex items-center gap-1.5">
                        <button @click="footerModal = 'privacidade'" class="inline-flex items-center rounded-lg bg-slate-50 px-2 py-1 text-[6.5px] font-bold uppercase tracking-wider text-slate-600 transition hover:bg-slate-100 hover:text-blue-700 border border-slate-200/60">Privacidade</button>
                        <button @click="footerModal = 'termos'" class="inline-flex items-center rounded-lg bg-slate-50 px-2 py-1 text-[6.5px] font-bold uppercase tracking-wider text-slate-600 transition hover:bg-slate-100 hover:text-blue-700 border border-slate-200/60">Termos</button>
                        <button @click="footerModal = 'suporte'" class="inline-flex items-center rounded-lg bg-slate-50 px-2 py-1 text-[6.5px] font-bold uppercase tracking-wider text-slate-600 transition hover:bg-slate-100 hover:text-blue-700 border border-slate-200/60">Suporte</button>
                        <span class="h-4 w-px bg-slate-200 mx-1"></span>
                        <p class="flex items-center gap-1.5 text-[10px] font-bold text-emerald-600 uppercase tracking-tight">
                            <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L4.5 20.29l.71.71L12 18l6.79 3 .71-.71z"/></svg>
                            Seguro
                        </p>
                    </div>
                </div>
            </footer>

            {{-- Modais do Rodapé --}}
            <x-modal-frame open-when="footerModal === 'privacidade'" close-with="footerModal = null" max-class="max-w-2xl">
                <div class="p-6">
                    <h4 class="text-lg font-bold text-blue-950 mb-4">Políticas de Privacidade</h4>
                    <div class="prose prose-sm text-slate-600 max-h-[60vh] overflow-y-auto">
                        <p>Sua privacidade é importante para nós. Esta política descreve como coletamos e usamos seus dados.</p>
                        <!-- Conteúdo real viria aqui -->
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button @click="footerModal = null" class="btn-brand-glow px-4 py-2 rounded-lg text-sm font-semibold">Fechar</button>
                    </div>
                </div>
            </x-modal-frame>

            <x-modal-frame open-when="footerModal === 'termos'" close-with="footerModal = null" max-class="max-w-2xl">
                <div class="p-6">
                    <h4 class="text-lg font-bold text-blue-950 mb-4">Termos de Uso</h4>
                    <div class="prose prose-sm text-slate-600 max-h-[60vh] overflow-y-auto">
                        <p>Ao utilizar a UnnicaPay, você concorda com nossos termos de prestação de serviços financeiros.</p>
                        <!-- Conteúdo real viria aqui -->
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button @click="footerModal = null" class="btn-brand-glow px-4 py-2 rounded-lg text-sm font-semibold">Fechar</button>
                    </div>
                </div>
            </x-modal-frame>

            <x-modal-frame open-when="footerModal === 'suporte'" close-with="footerModal = null" max-class="max-w-md">
                <div class="p-6 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-600 mb-4">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </div>
                    <h4 class="text-lg font-bold text-blue-950 mb-2">Central de Suporte</h4>
                    <p class="text-sm text-slate-600 mb-6">Precisa de ajuda? Nossa equipe está pronta para atender você.</p>
                    <div class="space-y-3">
                        <a href="mailto:suporte@unnicapay.com.br" class="flex items-center justify-center gap-2 w-full py-2 px-4 rounded-lg border border-slate-200 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            suporte@unnicapay.com.br
                        </a>
                        <button @click="footerModal = null" class="w-full py-2 px-4 rounded-lg bg-slate-100 text-sm font-semibold text-slate-600 hover:bg-slate-200 transition">Voltar</button>
                    </div>
                </div>
            </x-modal-frame>
        </div>

        @include('components.finance-chat-widget')
        @include('components.page-nav-loader')

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (typeof Echo !== 'undefined') {
                    Echo.private('App.Models.User.{{ auth()->id() }}')
                        .notification((notification) => {
                            if (window.Unnicapay && window.Unnicapay.notify) {
                                window.Unnicapay.notify(notification.type, notification.message, {
                                    title: notification.title,
                                    link: notification.link
                                });
                            }
                            
                            // Update notification dot
                            const dot = document.querySelector('.app-header-icon-btn .bg-red-500');
                            if (!dot) {
                                const btn = document.querySelector('.app-header-icon-btn');
                                if (btn) {
                                    const span = document.createElement('span');
                                    span.className = 'absolute top-0 right-0 block h-2 w-2 rounded-full bg-red-500 ring-2 ring-white';
                                    btn.appendChild(span);
                                }
                            }
                        });
                }
            });
        </script>
    </body>
</html>
