@props([
    'href' => '#',
    'variant' => 'soft-emerald',
])

@php
    $base = 'inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs font-medium transition';
    $variants = [
        'soft-emerald' => 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100',
        'soft-indigo'  => 'bg-yellow-50 text-amber-700 border border-yellow-200 hover:bg-yellow-100',
        'solid-emerald'=> 'bg-emerald-600 text-white hover:bg-emerald-700',
        'solid-yellow' => 'bg-yellow-500 text-white hover:bg-yellow-600',
    ];
    $classes = $base.' '.($variants[$variant] ?? $variants['soft-emerald']);
@endphp

<a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
    @isset($icon)
        {{ $icon }}
    @endisset
    <span>{{ $slot }}</span>
    
</a>
