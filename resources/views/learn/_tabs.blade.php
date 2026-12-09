{{-- Tabs shared by the "Belajar" pages. --}}
@php
    $learnTabs = [
        ['learn', 'Belajar', '📚', ['learn']],
        ['learn.champions', 'Champion', '🐾', ['learn.champions', 'learn.champion', 'champions']],
        ['learn.items', 'Item', '🛡️', ['learn.items']],
        ['learn.runes', 'Rune', '🔮', ['learn.runes']],
        ['learn.guide', 'Panduan', '🧭', ['learn.guide']],
        ['learn.videos', 'Video', '🎬', ['learn.videos']],
    ];
@endphp
<nav class="mb-4 flex gap-0.5 overflow-x-auto border-b border-slate-800 no-scrollbar" aria-label="Menu belajar">
    @foreach ($learnTabs as [$route, $label, $icon, $active])
        <a href="{{ route($route) }}" @if (request()->routeIs(...$active)) aria-current="page" @endif
           @class(['-mb-px whitespace-nowrap border-b-[3px] px-3.5 py-2.5 text-sm font-extrabold transition sm:px-4', 'border-violet-400 text-white' => request()->routeIs(...$active), 'border-transparent text-slate-400 hover:text-white' => ! request()->routeIs(...$active)])>{{ $icon }} {{ $label }}</a>
    @endforeach
</nav>