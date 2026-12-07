{{-- The avatar of a member with the frame they equipped: their chosen picture, else a letter. Size and text classes come from the caller. --}}
@props(['member' => null, 'name' => null, 'frame' => null, 'size' => 'size-6 rounded-full text-xs'])
@php
    $ring = \App\Services\Shop\Shop::frame($frame ?? $member?->frame_key);
    $letter = mb_strtoupper(mb_substr($name ?? $member?->display_name ?? '?', 0, 1));
    $picture = app(\App\Services\Member\Avatars::class)->url($member);
    $style = $ring
        ? 'border-color:'.$ring['color'].($ring['glow'] ? ';box-shadow:0 0 0 2px '.$ring['glow'].',0 0 12px '.$ring['color'].'88' : '')
        : null;
@endphp
<span {{ $attributes->class(['relative grid shrink-0 place-items-center overflow-hidden border-2 bg-slate-800 font-extrabold text-white', 'border-amber-700' => ! $ring, $size]) }} @if ($style) style="{{ $style }}" @endif aria-hidden="true">@if ($picture)<img src="{{ $picture }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">@else{{ $letter }}@endif</span>
