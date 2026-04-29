<x-guest-layout>
    <div class="mb-6 border-b border-slate-100 pb-5">
        <h2 class="text-xl font-semibold tracking-tight text-slate-900">Recuperar palavra-passe</h2>
        <p class="mt-1 text-sm text-slate-500">
            Indique o seu e-mail e enviaremos um link para definir uma nova palavra-passe.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="E-mail" class="text-slate-700" />
            <x-text-input id="email" class="auth-login-input mt-2 block w-full ring-0 focus:ring-0 focus:ring-offset-0" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex flex-col-reverse gap-3 pt-1 sm:flex-row sm:justify-end">
            <a href="{{ route('login') }}" class="text-center text-sm font-medium text-slate-600 underline-offset-2 transition hover:text-[var(--brand)] hover:underline sm:mr-auto sm:text-left">
                Voltar ao login
            </a>
            <button type="submit" class="auth-login__submit w-full sm:w-auto">Enviar link</button>
        </div>
    </form>
</x-guest-layout>
