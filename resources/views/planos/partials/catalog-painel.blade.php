@php
    $toolbarTitle = $toolbarTitle ?? 'Catálogo';
    $newButtonLabel = $newButtonLabel ?? 'Novo plano';
    $emptyListMessage = $emptyListMessage ?? 'Nenhum plano cadastrado.';
@endphp

<x-ui.table-panel scroll-class="min-h-[24rem]">
    <x-slot name="toolbar">
        <div class="flex shrink-0 items-center gap-2 text-slate-800">
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg app-bg-brand-soft app-text-brand">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            </span>
            <h3 class="whitespace-nowrap text-sm font-semibold">{{ $toolbarTitle }}</h3>
        </div>
        <div class="flex min-w-0 w-full flex-1 flex-col gap-2 sm:flex-row sm:items-stretch sm:gap-3">
            <div class="relative min-w-0 flex-1 sm:flex-[2]">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 app-brand-muted">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input
                    type="search"
                    x-model="search"
                    placeholder="Buscar por nome, SKU, descrição, UUID…"
                    class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 app-input-focus focus:outline-none"
                />
            </div>
            <select
                x-model="statusFilter"
                class="min-h-[2.5rem] w-full min-w-0 flex-1 rounded-lg border border-slate-200 bg-white py-2 pl-3 pr-8 text-sm text-slate-800 app-input-focus focus:outline-none sm:min-w-[12rem] sm:flex-1"
            >
                <option value="">Todos os status</option>
                <option value="Ativo">Ativo</option>
                <option value="Inativo">Inativo</option>
            </select>
            <button
                type="button"
                class="btn-brand-glow inline-flex min-h-[3rem] shrink-0 items-center justify-center gap-2 rounded-xl px-6 text-base font-semibold sm:min-w-[11rem]"
                @click="openCreate()"
            >
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                {{ $newButtonLabel }}
            </button>
        </div>
    </x-slot>

    <table class="min-w-full divide-y divide-brand-soft">
        <thead class="app-thead-brand">
            <tr>
                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">ID</th>
                <th class="min-w-[10rem] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Nome</th>
                <th class="hidden lg:table-cell whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">SKU</th>
                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Tipo</th>
                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Valor</th>
                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Clientes</th>
                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Status</th>
                <th class="hidden md:table-cell max-w-[8rem] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">UUID remoto</th>
                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-950">Criação</th>
                <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-950">Ações</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-brand-soft bg-white text-sm">
            @forelse ($planos as $p)
                @php
                    $tipoLabel = \App\Models\Plano::tipoLabel($p->tipo);
                    $valorFmt = number_format((float) $p->valor, 2, ',', '.');
                    $valorBusca = 'r$ ' . $valorFmt;
                    $statusLabel = \App\Models\Plano::statusLabel($p->status);
                    $cbUuid = $p->clientbase_product_uuid ? (string) $p->clientbase_product_uuid : '';
                    $cbShort = $cbUuid !== '' ? \Illuminate\Support\Str::limit($cbUuid, 14, '…') : '—';
                    $delayMode = (string) ($p->first_payment_delay_mode ?? \App\Models\Plano::FIRST_PAYMENT_DELAY_NONE);
                    $delayCustom = $p->first_payment_custom_date?->format('Y-m-d') ?? '';
                    $delayLabel = match ($delayMode) {
                        \App\Models\Plano::FIRST_PAYMENT_DELAY_30_DAYS => '30 dias após emissão',
                        \App\Models\Plano::FIRST_PAYMENT_DELAY_CUSTOM => $delayCustom !== '' ? ('Data: '.$delayCustom) : 'Data personalizada',
                        default => 'Sem regra extra',
                    };
                    $payload = [
                        'id' => $p->id,
                        'nome' => $p->nome,
                        'description' => $p->description ?? '',
                        'sku' => $p->sku ?? '',
                        'tipo' => $p->tipo,
                        'tipo_label' => $tipoLabel,
                        'valor' => (string) $p->valor,
                        'status' => $p->status,
                        'clientbase_product_uuid' => $cbUuid,
                        'created_at' => $p->created_at->format('d/m/Y'),
                        'has_adhesion_fee' => (bool) ($p->has_adhesion_fee ?? false),
                        'adhesion_fee' => (string) ($p->adhesion_fee ?? ''),
                        'first_payment_delay_mode' => $delayMode,
                        'first_payment_custom_date' => $delayCustom,
                        'first_payment_delay_label' => $delayLabel,
                        'redirect_after_payment_url' => (string) ($p->redirect_after_payment_url ?? ''),
                    ];
                @endphp
                <tr
                    class="app-tr-hover-brand transition"
                    x-show="filterPlano(@js($statusLabel), @js($p->nome), @js((string) $p->id), @js($tipoLabel), @js($valorBusca), @js($p->description ?? ''), @js($p->sku ?? ''), @js($cbUuid))"
                >
                    <td class="px-4 py-3 font-medium text-slate-800">#{{ str_pad((string) $p->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td class="px-4 py-3 text-slate-700">
                        <div class="font-medium text-slate-900">{{ $p->nome }}</div>
                        @if (filled($p->description))
                            <div class="mt-0.5 line-clamp-2 text-xs text-slate-500" title="{{ $p->description }}">{{ $p->description }}</div>
                        @endif
                    </td>
                    <td class="hidden lg:table-cell whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600">{{ $p->sku ?: '—' }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $tipoLabel }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">R$ {{ $valorFmt }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ number_format((int) $p->clientes_count, 0, ',', '.') }}</td>
                    <td class="px-4 py-3">
                        @if ($p->status === \App\Models\Plano::STATUS_ATIVO)
                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800">Ativo</span>
                        @else
                            <span class="rounded-full bg-slate-200 px-2 py-1 text-xs font-medium text-slate-800">Inativo</span>
                        @endif
                    </td>
                    <td class="hidden md:table-cell max-w-[8rem] truncate px-4 py-3 font-mono text-xs text-slate-600" title="{{ $cbUuid !== '' ? $cbUuid : '' }}">{{ $cbShort }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $p->created_at->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 text-right">
                        <button
                            type="button"
                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition app-icon-action-btn"
                            @click.stop="toggleRowActions('pl{{ $p->id }}', $event, @js($payload))"
                            aria-label="Ações"
                            :aria-expanded="openRowId === 'pl{{ $p->id }}'"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="px-4 py-8 text-center text-sm text-slate-500">{{ $emptyListMessage }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($planos->hasPages())
        <x-slot name="footer">
            {{ $planos->links() }}
        </x-slot>
    @endif
</x-ui.table-panel>

<template x-teleport="body">
    <div
        x-show="openRowId !== null"
        x-cloak
        x-transition
        class="app-actions-menu fixed z-[200] w-52 min-w-[13rem] rounded-xl bg-white p-1 app-actions-popover-border"
        :style="`top:${menuTop}px;left:${menuLeft}px`"
        @click.outside="openRowId = null; actionPlano = null"
    >
        <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openShow(actionPlano); openRowId = null">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            <span>Ver detalhes</span>
        </button>
        <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition app-hover-menu-row" @click="openEdit(actionPlano); openRowId = null">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="app-text-brand" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            <span>Editar</span>
        </button>
        <form :action="actionPlano ? `{{ url('planos') }}/${actionPlano.id}/toggle-status` : '#'" method="post" class="contents" x-show="actionPlano">
            @csrf
            <button type="submit" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-amber-50 hover:text-amber-900" @click="openRowId = null">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-amber-700" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                <span x-text="actionPlano && actionPlano.status === 'ativo' ? 'Desativar' : 'Ativar'"></span>
            </button>
        </form>
        <button type="button" class="app-actions-menu__btn rounded-lg border-0 bg-transparent px-2 py-1.5 text-[0.6875rem] font-medium leading-tight text-slate-600 transition hover:bg-red-50 hover:text-red-700" @click="openDelete(actionPlano); openRowId = null">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-red-600" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            <span>Excluir</span>
        </button>
    </div>
</template>

@include('planos.modals.create')
@include('planos.modals.edit')
@include('planos.modals.show')
@include('planos.modals.delete')
