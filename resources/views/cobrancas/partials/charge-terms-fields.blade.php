{{-- Multas/juros, desconto em dia, Serasa. $mode: 'create' | 'edit' --}}
@php
    $isEdit = ($mode ?? 'create') === 'edit';
    $idp = $idPrefix ?? 'ct';
@endphp
<div class="border-t border-slate-200/90 pt-5">
    <div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 shadow-sm app-report-strip">
        <span class="app-report-strip-icon h-9 w-9 shrink-0">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 1v8m0 0v1"/></svg>
        </span>
        <span class="text-sm font-semibold tracking-tight text-blue-950">Multas, juros, desconto e Serasa</span>
    </div>
    <p class="mt-2 text-xs text-slate-500">Percentuais sobre o valor da cobrança (0–100). A negativação no Serasa é uma <strong class="font-medium text-slate-700">regra registada</strong> neste painel; a execução depende da integração contratada com o bureau.</p>
</div>
<div class="mt-4 space-y-4" x-data="{ 
    hasTerms: {{ $isEdit ? 'true' : 'false' }},
    defaultFine: '2.00',
    defaultInterest: '1.00'
}">
    <div class="flex items-center gap-3">
        <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-blue-950">
            <input type="checkbox" class="rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]" x-model="hasTerms" />
            <span>Aplicar multa e juros nesta cobrança</span>
        </label>
    </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-3 gap-y-4 sm:gap-x-4" x-show="hasTerms" x-cloak x-transition>
        <div class="min-w-0">
            <label class="mb-1 block text-xs font-medium text-slate-600" for="{{ $idp }}-fine">Multa por atraso (%)</label>
            @if ($isEdit)
                <input id="{{ $idp }}-fine" name="fine_percent" type="number" step="0.001" min="0" max="100" x-model="formCobranca.fine_percent" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            @else
                <input id="{{ $idp }}-fine" name="fine_percent" type="number" step="0.001" min="0" max="100" x-bind:value="hasTerms ? defaultFine : ''" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            @endif
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-xs font-medium text-slate-600" for="{{ $idp }}-interest">Juros de mora (% ao mês)</label>
            @if ($isEdit)
                <input id="{{ $idp }}-interest" name="interest_percent_month" type="number" step="0.001" min="0" max="100" x-model="formCobranca.interest_percent_month" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            @else
                <input id="{{ $idp }}-interest" name="interest_percent_month" type="number" step="0.001" min="0" max="100" x-bind:value="hasTerms ? defaultInterest : ''" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            @endif
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-xs font-medium text-slate-600">Política de Juros</label>
            <select name="interest_policy" @if($isEdit) x-model="formCobranca.interest_policy" @endif class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                <option value="no_interest">Sem Juros</option>
                <option value="market">Mercado</option>
                <option value="custom">Personalizada</option>
            </select>
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-xs font-medium text-slate-600">Política de Desconto</label>
            <select name="discount_policy" @if($isEdit) x-model="formCobranca.discount_policy" @endif class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                <option value="no_discount">Sem Desconto</option>
                <option value="tiers">Escalonado (Tiers)</option>
            </select>
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-xs font-medium text-slate-600">Política de Bônus</label>
            <select name="bonus_policy" @if($isEdit) x-model="formCobranca.bonus_policy" @endif class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                <option value="no_bonus">Sem Bônus</option>
                <option value="fixed">Fixo</option>
                <option value="percentage">Percentual</option>
            </select>
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-xs font-medium text-slate-600">Política de NFSe</label>
            <select name="nfse_policy" @if($isEdit) x-model="formCobranca.nfse_policy" @endif class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                <option value="no_nfse">Sem NFSe</option>
                <option value="automatic">Automática</option>
                <option value="manual">Manual</option>
            </select>
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-xs font-medium text-slate-600">Limite de Dias p/ Pagamento</label>
            <input name="limit_days_for_payment" type="number" min="1" max="365" @if($isEdit) x-model="formCobranca.limit_days_for_payment" @endif placeholder="Ex: 30" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-xs font-medium text-slate-600">Dia de Vencimento (1-31)</label>
            <input name="due_day" type="number" min="1" max="31" @if($isEdit) x-model="formCobranca.due_day" @endif placeholder="Ex: 10" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
        </div>
        <div class="min-w-0 sm:col-span-2">
            <label class="mb-1 block text-xs font-medium text-slate-600">Tipo de Vencimento</label>
            <select name="due_type" @if($isEdit) x-model="formCobranca.due_type" @endif class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none">
                <option value="immediate_charge">Imediato</option>
                <option value="immediate_charge_and_specified_charge">Imediato + Data Especificada</option>
                <option value="due_day">Dia Fixo</option>
            </select>
        </div>
        <div class="min-w-0 sm:col-span-2">
            <label class="mb-1 block text-xs font-medium text-slate-600" for="{{ $idp }}-discount">Desconto por pagamento em dia (%)</label>
            @if ($isEdit)
                <input id="{{ $idp }}-discount" name="on_time_discount_percent" type="number" step="0.001" min="0" max="100" x-model="formCobranca.on_time_discount_percent" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            @else
                <input id="{{ $idp }}-discount" name="on_time_discount_percent" type="number" step="0.001" min="0" max="100" placeholder="Opcional" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
            @endif
        </div>
        <div class="min-w-0 sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-3">
            <label class="inline-flex cursor-pointer items-start gap-2 text-sm text-slate-800">
                <input type="checkbox" name="send_customer_welcome" value="1" class="mt-0.5 rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]" @if($isEdit) x-bind:checked="formCobranca.send_customer_welcome" @change="formCobranca.send_customer_welcome = $event.target.checked" @endif />
                <span>Enviar boas-vindas ao cliente</span>
            </label>
        </div>
        <div class="min-w-0 sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-3">
            @if ($isEdit)
                <label class="inline-flex cursor-pointer items-start gap-2 text-sm text-slate-800">
                    <input type="checkbox" name="serasa_negativation_enabled" value="1" class="mt-0.5 rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]" x-bind:checked="formCobranca.serasa_negativation_enabled === true || formCobranca.serasa_negativation_enabled === 1 || formCobranca.serasa_negativation_enabled === '1'" @change="formCobranca.serasa_negativation_enabled = $event.target.checked" />
                    <span>Negativar o cliente no Serasa após atraso</span>
                </label>
            @else
                <label class="inline-flex cursor-pointer items-start gap-2 text-sm text-slate-800">
                    <input type="checkbox" name="serasa_negativation_enabled" value="1" class="mt-0.5 rounded border-slate-300 text-[var(--brand,#1d4ed8)] focus:ring-[var(--brand,#1d4ed8)]" />
                    <span>Negativar o cliente no Serasa após atraso</span>
                </label>
            @endif
            <p class="mt-2 pl-6 text-xs text-slate-500">Quando ativo, a regra padrão é após <strong class="text-slate-700">15 dias</strong> de atraso; pode ajustar abaixo.</p>
            <div class="mt-3 pl-6 sm:max-w-xs">
                <label class="mb-1 block text-xs font-medium text-slate-600" for="{{ $idp }}-serasa-days">Dias de atraso antes da negativação</label>
                @if ($isEdit)
                    <input id="{{ $idp }}-serasa-days" name="serasa_negativation_after_days" type="number" min="1" max="180" x-model="formCobranca.serasa_negativation_after_days" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                @else
                    <input id="{{ $idp }}-serasa-days" name="serasa_negativation_after_days" type="number" min="1" max="180" value="15" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 app-input-focus focus:outline-none" />
                @endif
            </div>
        </div>
    </div>
</div>
