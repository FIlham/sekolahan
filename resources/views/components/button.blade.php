@props([
    'variant' => 'secondary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-control font-semibold leading-tight text-center transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed';

    $variants = [
        'primary' => 'bg-accent text-white border border-accent hover:bg-accent-hover',
        'secondary' => 'bg-surface text-ink border border-line-strong hover:bg-surface-subtle',
        'danger' => 'bg-danger text-white border border-danger hover:bg-[#911B13]',
        'danger-outline' => 'bg-surface text-danger border border-danger hover:bg-danger-bg',
        'ghost' => 'bg-transparent text-ink border border-transparent hover:bg-surface-subtle',
    ];

    $sizes = [
        'sm' => 'min-h-12 px-3 text-base lg:min-h-10 lg:text-sm',
        'md' => 'min-h-12 px-4 text-base lg:min-h-10 lg:text-sm',
        'touch' => 'min-h-12 px-4 text-base',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['secondary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
