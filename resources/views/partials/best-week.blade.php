{{-- "Best this week": the standout games of the last 7 days, as compact cards for the side column. --}}
@php
    $tints = [
        'carry' => ['border-amber-500/30 bg-amber-500/5', 'bg-amber-500/15 text-amber-300'],
        'comeback' => ['border-sky-500/30 bg-sky-500/5', 'bg-sky-500/15 text-sky-300'],
        'chaos' => ['border-rose-500/30 bg-rose-500/5', 'bg-rose-500/15 text-rose-300'],
        'tilt' => ['border-slate-600/50 bg-slate-800/40', 'bg-slate-700 text-slate-300'],
    ];
@endphp

@if (count($weekly['best']) > 0 || $bestMode !== null || $weekly['games'] > 0)
    <section aria-labelledby="best-week" id="best">
        <h2 id="best-week" class="text-lg font-semibold tracking-tight text-white">Best this week</h2>
        <p class="mt-1 text-sm text-slate-400">Game paling menonjol dari semua pemain dalam {{ \App\Services\Stats\WeeklyHighlights::DAYS }} hari terakhir.</p>

        <form method="GET" action="{{ route('leaderboard') }}#best" class="mt-2">
            <input type="hidden" name="queue" value="{{ $queue->slug() }}">
            <input type="hidden" name="period" value="{{ $period->value }}">
            <label for="best-mode" class="sr-only">Mode game</label>
            <select id="best-mode" name="best" onchange="this.form.submit()"
                    class="rounded-md border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
                <option value="">Semua mode</option>
                @foreach ($trackedModes as $mode)
                    <option value="{{ $mode->slug() }}" @selected($bestMode === $mode)>{{ $mode->label() }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="ml-2 rounded-md border border-slate-700 px-3 py-1.5 text-sm text-slate-200">Terapkan</button></noscript>
        </form>

        @if (count($weekly['best']) === 0)
            <p class="mt-3 rounded-xl border border-dashed border-slate-700 p-5 text-center text-sm text-slate-400">
                Belum ada game {{ $bestMode?->label() }} minggu ini.
            </p>
        @endif

        <div class="mt-3 space-y-3">
            @foreach ($weekly['best'] as $item)
                @php
                    $g = $item['game'];
                    [$box, $chip] = $tints[$item['key']];
                @endphp
                <div>
                    <p class="mb-1.5 flex items-center gap-2 text-sm text-slate-400">
                        <span class="rounded px-1.5 py-0.5 text-[11px] font-bold tracking-wide {{ $chip }}">{{ $item['label'] }}</span>
                        {{ $item['blurb'] }}
                    </p>
                    <a href="{{ route('matches.show', $g['match_id']) }}"
                       @class([
                           'flex items-center gap-3 rounded-xl border p-3 transition hover:brightness-125', $box,
                           'glow-mvp' => $g['badge'] === 'MVP',
                           'glow-ace' => $g['badge'] === 'ACE',
                       ])>
                        <x-champion-icon :name="$g['champion_name']" :id="$g['champion_id']" size="size-11" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-sky-300">{{ $g['player']->name }}</span>
                            <span class="block text-lg font-extrabold leading-tight tabular-nums text-white">
                                {{ $g['kills'] }} <span class="text-slate-500">/</span> <span class="text-rose-300">{{ $g['deaths'] }}</span> <span class="text-slate-500">/</span> {{ $g['assists'] }}
                            </span>
                            <span class="block truncate text-[11px] text-slate-400">{{ \App\Support\Format::number($g['kda'], 1) }} KDA · {{ \App\Support\Format::number($g['cs_per_min'], 1) }} CS/m · {{ \App\Support\Format::duration($g['duration']) }}</span>
                        </span>
                        <span class="text-right">
                            <span class="block text-2xl font-extrabold tabular-nums text-white">{{ $g['score'] }}</span>
                            @if ($g['badge'])
                                <span class="block text-[11px] font-bold text-amber-300">{{ $g['badge'] }}</span>
                            @else
                                <span @class(['block text-[11px]', 'text-emerald-400' => $g['win'], 'text-rose-400' => ! $g['win']])>{{ $g['win'] ? 'Win' : 'Lose' }}</span>
                            @endif
                        </span>
                    </a>
                </div>
            @endforeach
        </div>
    </section>
@endif
