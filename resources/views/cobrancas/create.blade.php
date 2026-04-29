<x-app-layout>
    <div class="p-6 lg:p-8">
        <x-ui.page>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Nova cobrança</p>
                    <h1 class="text-xl font-semibold tracking-tight text-blue-950">Registrar cobrança</h1>
                    @if ($cliente)
                        <p class="mt-1 text-sm text-slate-600">Cliente: <span class="font-medium text-slate-800">{{ $cliente->name }}</span></p>
                    @endif
                </div>
                <a href="{{ $cliente ? route('clientes.historico', $cliente) : route('clientes.index') }}" class="btn-outline-brand-glow gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold shadow-sm">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Voltar
                </a>
            </div>

            <x-ui.panel>
                <p class="text-sm leading-relaxed text-slate-600">
                    O fluxo completo de criação de cobrança (valor, parcelas, notificação e confirmação) será integrado aqui.
                    Por enquanto utilize esta rota como destino do atalho <strong>Cobrar cliente</strong> na lista de clientes.
                </p>
                @if ($cliente)
                    <dl class="mt-4 grid gap-3 border-t border-blue-100/80 pt-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-slate-500">CPF/CNPJ</dt>
                            <dd class="text-slate-800">{{ $cliente->document ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-500">E-mail</dt>
                            <dd class="text-slate-800">{{ $cliente->email ?: '—' }}</dd>
                        </div>
                        @php
                            $temEndereco = $cliente->street || $cliente->city || $cliente->zip_code;
                        @endphp
                        @if ($temEndereco)
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-medium text-slate-500">Endereço</dt>
                                <dd class="text-slate-800">
                                    {{ collect([
                                        trim(implode(', ', array_filter([$cliente->street, $cliente->number]))),
                                        $cliente->complement,
                                        $cliente->neighborhood,
                                        trim(implode(' — ', array_filter([$cliente->city, $cliente->state]))),
                                        $cliente->zip_code,
                                    ])->filter()->implode(' · ') ?: '—' }}
                                </dd>
                            </div>
                        @endif
                    </dl>
                @endif
            </x-ui.panel>
        </x-ui.page>
    </div>
</x-app-layout>
