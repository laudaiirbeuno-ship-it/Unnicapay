<x-guest-layout>
    <div class="mb-6 border-b border-slate-100 pb-5">
        <h2 class="text-xl font-semibold tracking-tight text-slate-900">Iniciar sessão</h2>
        <p class="mt-1 text-sm text-slate-500">Aceda ao painel com a sua conta.</p>
    </div>

    @if (session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-900" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="E-mail" class="text-slate-700" />
            <x-text-input
                id="email"
                class="auth-login-input mt-2 block w-full ring-0 focus:ring-0 focus:ring-offset-0"
                type="email"
                name="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div x-data="{ showPassword: false }">
            <x-input-label for="password" value="Palavra-passe" class="text-slate-700" />
            <div class="relative mt-2">
                <x-text-input
                    id="password"
                    class="auth-login-input block w-full pr-11 ring-0 focus:ring-0 focus:ring-offset-0"
                    x-bind:type="showPassword ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="current-password"
                />
                <button
                    type="button"
                    class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-slate-500 transition hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand)]"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Ocultar palavra-passe' : 'Mostrar palavra-passe'"
                    tabindex="0"
                >
                    <svg x-show="!showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg x-cloak x-show="showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="auth-login-checkbox rounded border-slate-300 shadow-sm focus:ring-[var(--brand)]"
                >
                <span class="text-sm text-slate-600">Manter sessão iniciada</span>
            </label>
        </div>

        <div class="flex flex-col-reverse gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
            @if (Route::has('password.request'))
                <a
                    class="text-center text-sm font-medium text-slate-600 underline-offset-2 transition hover:text-[var(--brand)] hover:underline sm:text-left"
                    href="{{ route('password.request') }}"
                >
                    Esqueceu a palavra-passe?
                </a>
            @else
                <span></span>
            @endif

            <button type="submit" class="auth-login__submit w-full shrink-0 sm:w-auto">
                Entrar
            </button>
        </div>
    </form>

    {{-- Google + Criar conta: imediatamente acima do rodapé © --}}
    <div class="mt-8 space-y-4 border-t border-slate-100 pt-6">
        @if (\App\Models\User::isPlatformGoogleOAuthEnabled())
            <a href="{{ route('auth.google.redirect') }}" class="auth-google-btn flex w-full items-center justify-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                Continuar com Google
            </a>
        @endif
        @if (Route::has('register'))
            <a
                href="{{ route('register') }}"
                class="flex w-full items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-100"
            >
                Criar conta com e-mail
            </a>
        @endif
        @if (\App\Models\User::isPlatformGoogleOAuthEnabled())
            <p class="text-center text-xs text-slate-500">Também pode usar o Google para entrar ou registar.</p>
        @endif
    </div>
</x-guest-layout>
