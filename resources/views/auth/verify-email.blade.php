<x-guest-layout>
    <div class="mb-6 border-b border-slate-100 pb-5">
        <h2 class="text-xl font-semibold tracking-tight text-slate-900">Verificar e-mail</h2>
        <p class="mt-1 text-sm text-slate-500">
            Obrigado pelo registo. Confirme o endereço de e-mail através da ligação que enviámos. Se não recebeu, pode pedir um novo envio.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-900">
            Foi enviado um novo link de verificação para o seu e-mail.
        </div>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="auth-login__submit w-full sm:w-auto">Reenviar e-mail de verificação</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center sm:text-right">
            @csrf
            <button type="submit" class="text-sm font-medium text-slate-600 underline-offset-2 transition hover:text-[var(--brand)] hover:underline">
                Terminar sessão
            </button>
        </form>
    </div>
</x-guest-layout>
