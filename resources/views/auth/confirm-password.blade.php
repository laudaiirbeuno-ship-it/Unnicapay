<x-guest-layout>
    <div class="mb-6 border-b border-slate-100 pb-5">
        <h2 class="text-xl font-semibold tracking-tight text-slate-900">Confirmar palavra-passe</h2>
        <p class="mt-1 text-sm text-slate-500">Esta área é protegida. Introduza a sua palavra-passe para continuar.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="password" value="Palavra-passe" class="text-slate-700" />
            <x-text-input id="password" class="auth-login-input mt-2 block w-full ring-0 focus:ring-0 focus:ring-offset-0" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end pt-1">
            <button type="submit" class="auth-login__submit w-full sm:w-auto">Confirmar</button>
        </div>
    </form>
</x-guest-layout>
