@props([
    'class' => '',
    'scrollClass' => '',
])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm app-surface-border '.$class]) }}>
    @isset($toolbar)
        <div class="mb-4 flex min-w-0 flex-col gap-3 sm:flex-row sm:items-center sm:gap-4">
            {{ $toolbar }}
        </div>
    @endisset
    <div class="{{ trim('overflow-x-auto rounded-xl border border-slate-200/90 app-surface-border '.$scrollClass) }}">
        {{ $slot }}
    </div>
    @isset($footer)
        <div class="mt-4 border-t border-slate-200/80 pt-4">
            {{ $footer }}
        </div>
    @endisset
</div>
