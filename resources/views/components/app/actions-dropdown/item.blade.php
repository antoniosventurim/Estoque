@props(['href' => null, 'icon' => null, 'variant' => 'default', 'type' => 'button'])
@php
    $base = 'flex w-full items-center gap-2 px-3 py-2 text-left text-[13px] transition-colors';
    $variants = [
        'default' => 'text-mv-text-secondary hover:bg-mv-surface2 hover:text-mv-text',
        'danger' => 'text-mv-danger hover:bg-mv-danger-bg',
    ];
    $classes = $base.' '.($variants[$variant] ?? $variants['default']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-app.icon :name="$icon" :size="14" />@endif{{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-app.icon :name="$icon" :size="14" />@endif{{ $slot }}
    </button>
@endif
