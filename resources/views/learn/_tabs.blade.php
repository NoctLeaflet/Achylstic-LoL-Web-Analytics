{{-- Tabs shared by the "Belajar" pages. --}}
@php
    $learnTabs = [
        ['learn.champions', 'Champion', '🐾', ['learn.champions', 'learn.champion']],
        ['learn.items', 'Item', '🛡️', ['learn.items']],
        ['learn.runes', 'Rune', '🔮', ['learn.runes']],
        ['learn.guide', 'Panduan', '🧭', ['learn.guide']],
    ];
@endphp
<nav class="mb-5 inline-flex flex-wrap gap-1 rounded-lg border border-slate-800 bg-slate-900/60 p-1" aria-label="Menu belajar">
    <a href="{{ route('learn') }}" class="rounded-md px-2.5 py-1.5 text-xs font-bold text-slate-400 hover:text-slate-200 sm:px-3">📚 Belajar</a>
    @foreach ($learnTabs as [$route, $label, $icon, $active])
        <a href="{{ route($route) }}" @if (request()->routeIs(...$active)) aria-current="page" @endif
           @class([
               'rounded-md px-2.5 py-1.5 text-xs font-bold sm:px-3',
               'bg-sky-900 text-sky-200' => request()->routeIs(...$active),
               'text-slate-400 hover:text-slate-200' => ! request()->routeIs(...$active),
           ])>{{ $icon }} {{ $label }}</a>
    @endforeach
</nav>
