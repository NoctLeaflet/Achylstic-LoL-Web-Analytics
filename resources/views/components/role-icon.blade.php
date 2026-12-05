{{-- Lane icon, drawn here so no extra image source is needed. "role" is a Riot position (TOP) or its label (Top). --}}
@props(['role'])

@php
    $labels = \App\Services\Stats\RoleCoverage::ROLES;
    $position = isset($labels[$role]) ? $role : array_search($role, $labels, true);
    $label = $labels[$position] ?? $role;
    $paths = [
        'TOP' => '<path d="M3 3h18l-4 4H7v10l-4 4z"/><path d="M10 10h8v8h-8z" opacity=".35"/>',
        'JUNGLE' => '<path d="M12 22c-1-6-4-11-8-14 5 1 7 4 8 7 1-5 1-9-1-13 4 4 5 8 4 13 1-3 3-6 6-7-3 3-5 8-5 14z"/>',
        'MIDDLE' => '<path d="M16 3h5v5L8 21H3v-5z"/><path d="M3 3h10L3 13zM21 21H11l10-10z" opacity=".35"/>',
        'BOTTOM' => '<path d="M21 21H3l4-4h10V7l4-4z"/><path d="M6 6h8v8H6z" opacity=".35"/>',
        'UTILITY' => '<path d="M9 6h6l-1.5 3L15 19l-3 3-3-3 1.5-10zM2 7h6l1 3-3 3-1-3zM22 7h-6l-1 3 3 3 1-3z"/>',
    ];
@endphp

@if (isset($paths[$position]))
    <svg {{ $attributes->class(['shrink-0 text-[#c8aa6e]', 'size-4' => ! str_contains($attributes->get('class', ''), 'size-')]) }}
         viewBox="0 0 24 24" fill="currentColor" role="img" aria-label="{{ $label }}"><title>{{ $label }}</title>{!! $paths[$position] !!}</svg>
@else
    <span {{ $attributes }}>{{ $label }}</span>
@endif
