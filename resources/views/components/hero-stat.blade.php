{{-- A small number box inside a page hero. --}}
@props(['label'])
<div {{ $attributes->class(['rounded-xl border border-white/15 bg-slate-950/70 px-3 py-1.5 text-xs text-slate-300']) }}>{{ $label }}<b class="block text-base leading-tight text-white">{{ $slot }}</b></div>
