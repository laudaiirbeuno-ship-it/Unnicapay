@props([
    'bind' => 'modal',
    'openWhen' => null,
    'closeWith' => null,
    'maxClass' => 'max-w-2xl',
])

@php
    $showExpr = ($openWhen !== null && $openWhen !== '') ? $openWhen : $bind;
    $closeExpr = ($closeWith !== null && $closeWith !== '') ? $closeWith : $bind.' = null';
@endphp

{{-- Teleport para <body> + classes no bundle Vite: evita modal no fim da página se custom.css falhar --}}
<template x-teleport="body">
    <div
        x-cloak
        x-show="{{ $showExpr }}"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="app-modal-root fixed inset-0 z-[300] flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm"
        @click.self="{{ $closeExpr }}"
        role="presentation"
    >
        <div
            class="app-modal-panel relative my-auto w-full {{ $maxClass }} rounded-2xl bg-white shadow-2xl ring-1 ring-blue-100/80"
            role="dialog"
            aria-modal="true"
            @click.stop
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-3 scale-[0.98]"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-[0.99]"
        >
            <div class="app-modal-accent-bar" aria-hidden="true"></div>
            {{ $slot }}
        </div>
    </div>
</template>
