@props(['clients'])

<div class="space-y-5">
    <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
        <span class="app-report-strip-icon h-9 w-9 shrink-0">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
        </span>
        <span class="text-sm font-semibold tracking-tight text-blue-950">Tipo e âmbito do relatório</span>
    </div>
    <div class="grid grid-cols-1 gap-x-3 gap-y-4 sm:grid-cols-2 sm:gap-x-4">
        <div class="min-w-0 sm:col-span-2">
            <label class="mb-1 block text-xs font-medium text-slate-600">Tipo de relatório (avançado) <span class="text-red-600">*</span></label>
            <select name="codigo_tipo" x-model="formRelatorio.codigo_tipo" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                @foreach ($tiposRelatorio as $codigo => $label)
                    <option value="{{ $codigo }}">{{ $label }}</option>
                @endforeach
            </select>
            @error('codigo_tipo')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="min-w-0 sm:col-span-2">
            <label class="mb-1 block text-xs font-medium text-slate-600">Escopo de clientes <span class="text-red-600">*</span></label>
            <select name="escopo" x-model="formRelatorio.escopo" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                @foreach ($escoposRelatorio as $codigo => $label)
                    <option value="{{ $codigo }}">{{ $label }}</option>
                @endforeach
            </select>
            @error('escopo')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="min-w-0 sm:col-span-2" x-show="formRelatorio.escopo === 'um_cliente'" x-cloak>
            <label class="mb-1 block text-xs font-medium text-slate-600">Cliente <span class="text-red-600">*</span></label>
            <select name="client_id" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" x-model="formRelatorio.client_id">
                <option value="">Selecione…</option>
                @foreach ($clients as $c)
                    <option value="{{ $c->id }}">{{ $c->name }} @if($c->document) — {{ $c->document }} @endif</option>
                @endforeach
            </select>
            @error('client_id')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="min-w-0 sm:col-span-2" x-show="formRelatorio.escopo === 'grupo_clientes'" x-cloak>
            <label class="mb-1 block text-xs font-medium text-slate-600">Grupo (Ctrl/Cmd para vários) <span class="text-red-600">*</span></label>
            <select name="client_ids[]" multiple size="8" x-model="formRelatorio.client_ids" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                @foreach ($clients as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            @error('client_ids')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="border-t border-slate-200/90 pt-5">
        <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
            <span class="app-report-strip-icon h-9 w-9 shrink-0">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </span>
            <span class="text-sm font-semibold tracking-tight text-blue-950">Período de análise</span>
        </div>
    </div>
    <div class="grid grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4">
        <div class="min-w-0">
            <label class="mb-1 block text-xs font-medium text-slate-600">Início <span class="text-red-600">*</span></label>
            <input name="periodo_inicio" type="date" x-model="formRelatorio.periodo_inicio" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            @error('periodo_inicio')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-xs font-medium text-slate-600">Fim <span class="text-red-600">*</span></label>
            <input name="periodo_fim" type="date" x-model="formRelatorio.periodo_fim" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            @error('periodo_fim')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <p class="rounded-lg border border-blue-100 bg-blue-50/60 px-3 py-2 text-xs text-slate-700">
        As colunas de indicadores (receita, cobranças, inadimplência, etc.) são <strong>preenchidas automaticamente</strong> com base nas cobranças do período e no escopo escolhido.
    </p>
</div>
