@props(['class' => ''])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm app-surface-border '.$class]) }}>
    @isset($heading)
        <div class="mb-4 flex items-center gap-2 text-slate-800">
            {{ $heading }}
        </div>
    @endisset
    <div class="app-chart-canvas-ring h-72 bg-white p-2">
        {{ $slot }}
    </div>
</div>
