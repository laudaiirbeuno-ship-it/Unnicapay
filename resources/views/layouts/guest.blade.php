<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Autenticação — {{ config('app.name', 'Unnicapay') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @php
            $vThemeCssGuest = file_exists(public_path('css/theme.css')) ? filemtime(public_path('css/theme.css')) : time();
            $vCustomCssGuest = file_exists(public_path('css/custom.css')) ? filemtime(public_path('css/custom.css')) : time();
        @endphp
        <link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ $vThemeCssGuest }}">
        <link rel="stylesheet" href="{{ asset('css/custom.css') }}?v={{ $vCustomCssGuest }}">
        <script src="{{ asset('js/app.js') }}" defer></script>
        <script src="{{ asset('js/notifications.js') }}" defer></script>
        <script src="{{ asset('js/sounds.js') }}" defer></script>
        @php
            $guestBrand = config('app.brand_color', '#1D4ED8');
            if (! is_string($guestBrand) || ! preg_match('/^#[0-9A-Fa-f]{6}$/', $guestBrand)) {
                $guestBrand = '#1D4ED8';
            }
        @endphp
    </head>
    <body class="auth-page min-h-screen bg-white font-sans text-slate-900 antialiased" style="--brand: {{ $guestBrand }};">
        <div class="flex min-h-screen flex-col lg:flex-row">
            {{-- Coluna esquerda: imagem + opacidade apenas aqui (não cobre o painel de login) --}}
            <div class="relative hidden min-h-0 flex-[1_1_46%] overflow-hidden lg:flex lg:min-h-screen lg:max-w-[46%]">
                <div
                    class="auth-page__bg auth-page__bg--hero"
                    style="background-image: url('{{ asset('images/login-gestao-empresa-bg.jpg') }}');"
                    aria-hidden="true"
                ></div>
                <div class="auth-page__overlay auth-page__overlay--hero" aria-hidden="true"></div>
                <div class="relative z-[2] flex flex-col justify-center px-8 py-14 text-white lg:px-14 xl:px-20">
                    <p class="text-sm font-semibold uppercase tracking-[0.2em] text-white/85">Gestão inteligente para sua empresa</p>
                    <h1 class="mt-4 max-w-lg text-3xl font-bold leading-tight tracking-tight xl:text-4xl">
                        Unnicapay
                    </h1>
                    <p class="mt-4 max-w-xl text-base leading-relaxed text-white/90">
                        O ecossistema mais completo de gestão, cobrança e pagamentos para empresas que querem crescer com controle total e eficiência. Centralize operações, automatize processos e tome decisões com base em dados reais — tudo em um único painel.
                    </p>
                    <ul class="mt-8 space-y-3 text-sm text-white/95">
                        <li class="flex items-start gap-2">
                            <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-xs font-bold">✓</span>
                            <span>Visão completa do seu negócio</span>
                        </li>
                        <li class="ml-7 text-xs text-white/85">Clientes, cobranças e fluxo de caixa integrados em tempo real.</li>
                        <li class="flex items-start gap-2">
                            <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-xs font-bold">✓</span>
                            <span>Automação de cobranças</span>
                        </li>
                        <li class="ml-7 text-xs text-white/85">Reduza inadimplência com cobranças automáticas via PIX, boleto e cartão.</li>
                        <li class="flex items-start gap-2">
                            <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-xs font-bold">✓</span>
                            <span>Relatórios estratégicos em tempo real</span>
                        </li>
                        <li class="ml-7 text-xs text-white/85">Acompanhe indicadores e tome decisões com mais segurança.</li>
                        <li class="flex items-start gap-2">
                            <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-xs font-bold">✓</span>
                            <span>Gestão de clientes e assinaturas</span>
                        </li>
                        <li class="ml-7 text-xs text-white/85">Controle planos, recorrências e histórico financeiro com facilidade.</li>
                        <li class="flex items-start gap-2">
                            <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-xs font-bold">✓</span>
                            <span>Personalização da sua marca</span>
                        </li>
                        <li class="ml-7 text-xs text-white/85">Deixe a plataforma com a identidade do seu negócio e aumente sua autoridade.</li>
                        <li class="flex items-start gap-2">
                            <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-xs font-bold">✓</span>
                            <span>Escalável e pronta para crescer com você</span>
                        </li>
                        <li class="ml-7 text-xs text-white/85">Estrutura preparada para pequenas, médias e grandes operações.</li>
                    </ul>
                    <div class="mt-8 max-w-xl">
                        <p class="text-lg font-semibold text-white">Comece agora</p>
                        <p class="mt-2 text-sm leading-relaxed text-white/90">Abra sua conta e leve sua gestão para o próximo nível. Simples, rápido e sem burocracia.</p>
                        <p class="mt-3 text-sm font-semibold text-white">Abra sua conta grátis agora</p>
                    </div>
                </div>
            </div>

            {{-- Coluna do login: fundo branco sólido — sem overlay por cima --}}
            <div class="auth-page__form-column relative z-20 flex min-h-screen flex-1 flex-col items-center justify-center bg-white px-4 py-10 sm:px-6 lg:py-14">
                <div class="auth-page__panel w-full max-w-md">
                    <div class="auth-page__panel-inner rounded-2xl border border-slate-200 bg-white p-6 shadow-[0_24px_48px_-12px_rgba(15,23,42,0.12)] sm:p-8">
                        <div class="mb-8 flex justify-center border-b border-slate-100 pb-6">
                            <a href="{{ url('/') }}" class="inline-flex items-center justify-center">
                                <img
                                    src="{{ asset('images/' . rawurlencode('Logo UnnicaPay com escudo e checkmark.png')) }}"
                                    alt="{{ config('app.name', 'Unnicapay') }}"
                                    class="h-12 w-auto max-w-full object-contain sm:h-14"
                                    width="280"
                                    height="96"
                                    decoding="async"
                                />
                            </a>
                        </div>

                        {{ $slot }}

                        <p class="mt-6 text-center text-xs text-slate-400">
                            © {{ date('Y') }} {{ config('app.name', 'Unnicapay') }}. Todos os direitos reservados.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        @include('components.page-nav-loader')
    </body>
</html>
