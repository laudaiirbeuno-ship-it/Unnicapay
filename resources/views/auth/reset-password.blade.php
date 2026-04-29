<x-guest-layout>
    <div class="mb-6 border-b border-slate-100 pb-5">
        <h2 class="text-xl font-semibold tracking-tight text-slate-900">Nova palavra-passe</h2>
        <p class="mt-1 text-sm text-slate-500">Defina uma nova palavra-passe para a sua conta.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-input-label for="email" value="E-mail" class="text-slate-700" />
            <x-text-input id="email" class="auth-login-input mt-2 block w-full ring-0 focus:ring-0 focus:ring-offset-0" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Nova palavra-passe" class="text-slate-700" />
            <x-text-input id="password" class="auth-login-input mt-2 block w-full ring-0 focus:ring-0 focus:ring-offset-0" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirmar palavra-passe" class="text-slate-700" />
            <x-text-input id="password_confirmation" class="auth-login-input mt-2 block w-full ring-0 focus:ring-0 focus:ring-offset-0" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="auth-login__submit w-full sm:w-auto">Guardar palavra-passe</button>
        </div>
    </form>
</x-guest-layout>
