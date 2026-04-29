@props(['class' => ''])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm app-surface-border '.$class]) }}>
    {{ $slot }}
</div>
