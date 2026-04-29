@php
    $isEdit = $prefix === 'edit';
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="mb-1 block text-xs font-medium text-slate-600" for="{{ $prefix }}-titulo">Título <span class="text-red-600">*</span></label>
        <input
            id="{{ $prefix }}-titulo"
            name="titulo"
            type="text"
            required
            maxlength="160"
            @if ($isEdit)
                x-model="form.titulo"
            @else
                value="{{ old('titulo') }}"
            @endif
            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none"
        />
    </div>

    <div>
        <label class="mb-1 block text-xs font-medium text-slate-600" for="{{ $prefix }}-client-id">Cliente</label>
        <select
            id="{{ $prefix }}-client-id"
            name="client_id"
            @if ($isEdit)
                x-model="form.client_id"
            @endif
            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none"
        >
            <option value="">Sem cliente</option>
            @foreach ($clientes as $cliente)
                <option value="{{ $cliente->id }}" @selected(! $isEdit && (string) old('client_id') === (string) $cliente->id)>
                    {{ $cliente->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="mb-1 block text-xs font-medium text-slate-600" for="{{ $prefix }}-status">Status <span class="text-red-600">*</span></label>
        <select
            id="{{ $prefix }}-status"
            name="status"
            required
            @if ($isEdit)
                x-model="form.status"
            @endif
            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none"
        >
            <option value="rascunho" @selected(! $isEdit && old('status', 'rascunho') === 'rascunho')>Rascunho</option>
            <option value="enviado" @selected(! $isEdit && old('status') === 'enviado')>Enviado</option>
            <option value="aprovado" @selected(! $isEdit && old('status') === 'aprovado')>Aprovado</option>
            <option value="rejeitado" @selected(! $isEdit && old('status') === 'rejeitado')>Rejeitado</option>
        </select>
    </div>

    <div>
        <label class="mb-1 block text-xs font-medium text-slate-600" for="{{ $prefix }}-valor">Valor total (R$) <span class="text-red-600">*</span></label>
        <input
            id="{{ $prefix }}-valor"
            name="valor_total"
            type="number"
            step="0.01"
            min="0"
            required
            @if ($isEdit)
                x-model="form.valor_total"
            @else
                value="{{ old('valor_total') }}"
            @endif
            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none"
        />
    </div>

    <div>
        <label class="mb-1 block text-xs font-medium text-slate-600" for="{{ $prefix }}-validade">Validade</label>
        <input
            id="{{ $prefix }}-validade"
            name="validade"
            type="date"
            @if ($isEdit)
                x-model="form.validade"
            @else
                value="{{ old('validade') }}"
            @endif
            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none"
        />
    </div>

    <div class="sm:col-span-2">
        <label class="mb-1 block text-xs font-medium text-slate-600" for="{{ $prefix }}-descricao">Descrição</label>
        <textarea
            id="{{ $prefix }}-descricao"
            name="descricao"
            rows="4"
            @if ($isEdit)
                x-model="form.descricao"
            @endif
            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none"
        >{{ $isEdit ? '' : old('descricao') }}</textarea>
    </div>
</div>

