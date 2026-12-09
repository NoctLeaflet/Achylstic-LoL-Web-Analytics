{{-- Tabs shared by the "Seru" pages. --}}
@php
    $funTabs = [['fun', '🎲 Seru'], ['fun.guess', '🎯 Tebak champion'], ['fun.quiz', '🧠 Kuis grup'], ['fun.bingo', '🍀 Bingo'], ['fun.roulette', '🎰 Roulette'], ['fun.wheel', '🎡 Roda hadiah'], ['fun.gacha', '🎁 Gacha'], ['fun.board', '🏅 Papan skor']];
@endphp
<nav class="mb-4 no-scrollbar flex gap-0.5 overflow-x-auto border-b border-slate-800" aria-label="Menu seru">
    @foreach ($funTabs as [$route, $label])
        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
           @class(['-mb-px whitespace-nowrap border-b-[3px] px-3.5 py-2.5 text-sm font-extrabold transition sm:px-4', 'border-pink-400 text-white' => request()->routeIs($route), 'border-transparent text-slate-400 hover:text-white' => ! request()->routeIs($route)])>{{ $label }}</a>
    @endforeach
</nav>