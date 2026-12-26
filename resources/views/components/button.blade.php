@props([
    'variant' => 'secondary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-control font-medium whitespace-nowrap transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed';

    $variants = [
        'primary' => 'bg-accent text-white border border-accent hover:bg-accent-hover',
        'secondary' => 'bg-surface text-ink border border-line hover:bg-surface-subtle hover:border-line-strong',
        'danger' => 'bg-danger text-white border border-danger hover:bg-[#911B13]',
        'danger-outline' => 'bg-surface text-danger border border-danger-border hover:bg-danger-bg',
        'ghost' => 'bg-transparent text-ink-muted border border-transparent hover:bg-surface-subtle hover:text-ink',
    ];

    $sizes = [
        'sm' => 'min-h-8 px-2.5 text-xs',
        'md' => 'min-h-9 px-3.5 text-sm',
        'touch' => 'min-h-11 px-4 text-sm',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['secondary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
