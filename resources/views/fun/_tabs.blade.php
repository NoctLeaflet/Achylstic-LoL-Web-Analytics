{{-- Tabs shared by the "Seru" pages. --}}
<nav class="mb-5 inline-flex flex-wrap gap-1 rounded-lg border border-slate-800 bg-slate-900/60 p-1" aria-label="Menu seru">
    <a href="{{ route('fun') }}" @class(['rounded-md px-2.5 py-1.5 text-xs font-bold sm:px-3', 'bg-sky-900 text-sky-200' => request()->routeIs('fun'), 'text-slate-400 hover:text-slate-200' => ! request()->routeIs('fun')])>🎲 Seru</a>
    <a href="{{ route('fun.guess') }}" @class(['rounded-md px-2.5 py-1.5 text-xs font-bold sm:px-3', 'bg-sky-900 text-sky-200' => request()->routeIs('fun.guess'), 'text-slate-400 hover:text-slate-200' => ! request()->routeIs('fun.guess')])>🎯 Tebak champion</a>
    <a href="{{ route('fun.quiz') }}" @class(['rounded-md px-2.5 py-1.5 text-xs font-bold sm:px-3', 'bg-sky-900 text-sky-200' => request()->routeIs('fun.quiz'), 'text-slate-400 hover:text-slate-200' => ! request()->routeIs('fun.quiz')])>🧠 Kuis grup</a>
    <a href="{{ route('fun.roulette') }}" @class(['rounded-md px-2.5 py-1.5 text-xs font-bold sm:px-3', 'bg-sky-900 text-sky-200' => request()->routeIs('fun.roulette'), 'text-slate-400 hover:text-slate-200' => ! request()->routeIs('fun.roulette')])>🎰 Roulette</a>
    <a href="{{ route('fun.wheel') }}" @class(['rounded-md px-2.5 py-1.5 text-xs font-bold sm:px-3', 'bg-sky-900 text-sky-200' => request()->routeIs('fun.wheel'), 'text-slate-400 hover:text-slate-200' => ! request()->routeIs('fun.wheel')])>🎡 Roda hukuman</a>
    <a href="{{ route('fun.board') }}" @class(['rounded-md px-2.5 py-1.5 text-xs font-bold sm:px-3', 'bg-sky-900 text-sky-200' => request()->routeIs('fun.board'), 'text-slate-400 hover:text-slate-200' => ! request()->routeIs('fun.board')])>🏅 Papan skor</a>
</nav>
