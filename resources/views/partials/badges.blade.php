{{-- The achievement badges on the dashboard, with a banner for the ones earned just now. Data: App\Services\Member\Badges::sync(). --}}
@foreach ($badges['fresh'] as $new)
    <div role="status" class="mt-3 flex items-center gap-3 rounded-2xl border border-amber-700/60 bg-gradient-to-br from-amber-950/60 to-slate-900 px-4 py-3">
        <span class="text-3xl" aria-hidden="true">{{ $new['icon'] }}</span>
        <div><b class="block text-white">Lencana baru: {{ $new['title'] }}</b><small class="text-slate-400">{{ $new['text'] }}. Lencana ini milikmu selamanya.</small></div>
    </div>
@endforeach

<section class="mt-3 rounded-2xl border border-slate-800 bg-slate-900 p-4">
    <div class="flex items-center gap-2">
        <h2 class="flex-1 font-bold text-white">🏅 Lencana</h2>
        <span class="rounded-full bg-amber-950 px-2.5 py-px text-[11px] font-extrabold text-amber-300">{{ $badges['earned'] }} dari {{ $badges['total'] }}</span>
    </div>
    <p class="mt-0.5 text-xs text-slate-400">Diraih sekali dan tetap milikmu, walau angkanya kemudian turun. Lencana juga tampil di papan penebak.</p>

    <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
        @foreach ($badges['items'] as $badge)
            <div @class([
                'relative rounded-xl border px-2.5 py-3 text-center',
                'border-amber-700/50 bg-gradient-to-br from-amber-950/50 to-slate-950' => $badge['got'],
                'border-slate-800 bg-slate-950/60' => ! $badge['got'],
            ])>
                @if ($badge['new']) <span class="absolute right-1.5 top-1.5 rounded-full bg-rose-600 px-1.5 text-[9px] font-extrabold text-white">BARU</span> @endif
                <span @class([
                    'mx-auto grid size-12 place-items-center rounded-full border-2 text-2xl',
                    'border-amber-600 bg-amber-950 shadow-[0_0_14px_rgba(245,158,11,.3)]' => $badge['got'],
                    'border-slate-700 bg-slate-800 opacity-50 grayscale' => ! $badge['got'],
                ]) aria-hidden="true">{{ $badge['icon'] }}</span>
                <b class="mt-1.5 block text-[13px] leading-tight text-white">{{ $badge['title'] }}</b>
                <small class="mt-0.5 block text-[11.5px] text-slate-500">{{ $badge['text'] }}</small>
                @if ($badge['got'])
                    <small class="block text-[11.5px] text-amber-300">Diraih {{ $badge['awarded_at']->copy()->setTimezone(\App\Services\Fun\DailyGuess::TIMEZONE)->translatedFormat('j M') }}</small>
                @else
                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-800"><i class="block h-full bg-sky-400" style="width: {{ round($badge['progress'] / $badge['target'] * 100) }}%"></i></div>
                    <small class="block text-[11.5px] text-slate-500">{{ number_format($badge['progress'], 0, ',', '.') }} / {{ number_format($badge['target'], 0, ',', '.') }}</small>
                @endif
            </div>
        @endforeach
    </div>
    <p class="mt-3 text-[11.5px] text-slate-500">Lencana tidak memberi koin, hanya kebanggaan. Progres dihitung dari data yang sudah ada.</p>
</section>
