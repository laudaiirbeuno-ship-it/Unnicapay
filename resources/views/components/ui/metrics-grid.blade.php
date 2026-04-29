@props([
    'columns' => 4,
])

@php
    $colClass = (int) $columns === 3
        ? 'md:grid-cols-3 xl:grid-cols-3'
        : 'md:grid-cols-2 xl:grid-cols-4';
@endphp

<div {{ $attributes->merge(['class' => 'grid grid-cols-1 gap-4 '.$colClass]) }}>
    {{ $slot }}
</div>