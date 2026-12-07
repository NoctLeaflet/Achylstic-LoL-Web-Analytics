{{-- A title pill. Pass a title key as :item (e.g. "raja-lane" or "weekly:vision"); the free default shows nothing. --}}
@props(['item' => null])
@php
    $badge = \App\Services\Shop\Shop::badge($item);
    $tone = match ($badge['rarity'] ?? null) {
        'rare' => 'bg-sky-950 text-sky-300',
        'epic' => 'bg-purple-950 text-purple-200',
        'legendary' => 'bg-amber-950 text-amber-300 shadow-[0_0_10px_#f59e0b55]',
        'weekly' => 'bg-emerald-950 text-emerald-300 ring-1 ring-emerald-700',
        default => 'bg-slate-800 text-slate-300',
    };
@endphp
@if ($badge)
    <span {{ $attributes->class(['ml-1 inline-block rounded-full px-2 py-px align-middle text-[11px] font-extrabold', $tone]) }}>{{ $badge['icon'] ? $badge['icon'].' ' : '' }}{{ $badge['label'] }}</span>
@endif
