{{-- One joke about a player; the colour follows its tone (see App\Services\Stats\PlayerQuips). --}}
@props(['joke'])

<p {{ $attributes->class([
    'flex gap-2 rounded-lg border-l-4 px-3 py-1.5 text-[13px] italic',
    'border-rose-400 bg-rose-500/10 text-rose-200' => $joke['tone'] === 'bad',
    'border-emerald-400 bg-emerald-500/10 text-emerald-200' => $joke['tone'] === 'good',
    'border-slate-500 bg-slate-800/60 text-slate-300' => $joke['tone'] === 'flat',
]) }}>
    <span class="not-italic" aria-hidden="true">💬</span>
    <span>{{ $joke['text'] }}</span>
</p>
