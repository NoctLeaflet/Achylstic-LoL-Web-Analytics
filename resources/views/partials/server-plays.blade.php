{{-- "When the Server Plays": a weekday x hour heatmap and a per-hour bar chart, in WIB. Fits the side column. --}}
@php
    $activityDays = \App\Services\Stats\ServerActivity::DAYS;
    $maxHour = max(collect($serverActivity['hours'])->max('games'), 1);
    $busiest = $serverActivity['busiest'];
    $hourLabel = fn (int $h) => sprintf('%02d.00', $h);
    $wins = collect($serverActivity['hours'])->sum('wins');
@endphp

<section aria-labelledby="server-plays">
    <h2 id="server-plays" class="text-lg font-semibold tracking-tight text-white">When the Server Plays</h2>
    <p class="mt-1 text-sm text-slate-400">Kapan grup paling sering main, waktu Indonesia (WIB). Setiap pemain yang ikut main dihitung sekali.</p>

    @if ($serverActivity['total'] === 0)
        <p class="mt-3 rounded-xl border border-dashed border-slate-700 p-5 text-center text-sm text-slate-400">Belum ada match tersimpan.</p>
    @else
        @if ($busiest)
            <p class="mt-2 text-sm text-slate-300">
                Paling ramai <span class="font-semibold text-white">{{ $busiest['day'] }} {{ $hourLabel($busiest['hour']) }}-{{ $hourLabel(($busiest['hour'] + 1) % 24) }}</span> &middot; {{ $busiest['games'] }} main
            </p>
        @endif

        <div class="mt-3 rounded-xl border border-slate-800 bg-slate-900/50 p-3">
            <p class="text-xs text-slate-400">
                Total <span class="font-semibold text-white">{{ $serverActivity['total'] }}</span> main ·
                <span class="font-semibold text-emerald-400">{{ $wins }}</span> menang ·
                <span class="font-semibold text-rose-400">{{ $serverActivity['total'] - $wins }}</span> kalah
            </p>

            <div class="ml-8 mt-2 grid grid-cols-[repeat(24,minmax(0,1fr))] gap-0.5 text-[10px] text-slate-500">
                @foreach (range(0, 23) as $hour)
                    <span>{{ $hour % 6 === 0 ? $hour : '' }}</span>
                @endforeach
            </div>

            @foreach ($activityDays as $d => $dayLabel)
                <div class="mt-1 flex items-center gap-1.5">
                    <span class="w-6.5 text-[11px] text-slate-500">{{ $dayLabel }}</span>
                    <div class="grid flex-1 grid-cols-[repeat(24,minmax(0,1fr))] gap-0.5">
                        @foreach (range(0, 23) as $hour)
                            @php
                                $cell = $serverActivity['cells'][$d][$hour];
                                $losses = $cell['games'] - $cell['wins'];
                                $alpha = round(0.3 + 0.7 * min($cell['games'], 7) / 7, 2);
                                $rgb = $cell['wins'] > $losses ? '52,211,153' : ($cell['wins'] < $losses ? '251,113,133' : '148,163,184');
                            @endphp
                            @if ($cell['games'] === 0)
                                <span class="h-4 rounded-sm bg-slate-800/50" title="{{ $dayLabel }} {{ $hourLabel($hour) }}: belum ada main"></span>
                            @else
                                <span class="h-4 rounded-sm" style="background-color: rgba({{ $rgb }}, {{ $alpha }})"
                                      title="{{ $dayLabel }} {{ $hourLabel($hour) }}: {{ $cell['games'] }} main, {{ $cell['wins'] }}W {{ $losses }}L"></span>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach

            <p class="mt-3 flex items-center gap-2 text-[11px] text-slate-500">
                Bad day
                <span class="h-2 w-20 rounded-full" style="background: linear-gradient(90deg, rgb(251,113,133), rgb(148,163,184), rgb(52,211,153))"></span>
                Good day
            </p>
        </div>

        <div class="mt-3 rounded-xl border border-slate-800 bg-slate-900/50 p-3">
            <div class="flex items-baseline justify-between gap-2">
                <h3 class="text-sm font-semibold text-white">Per jam</h3>
                <p class="text-[11px] text-slate-500">Hijau = menang, merah = kalah.</p>
            </div>
            <div class="mt-3 grid grid-cols-[repeat(24,minmax(0,1fr))] gap-0.5">
                @foreach (range(0, 23) as $hour)
                    @php
                        $h = $serverActivity['hours'][$hour];
                        $hLosses = $h['games'] - $h['wins'];
                    @endphp
                    <div class="flex h-32 flex-col justify-end" title="{{ $hourLabel($hour) }}: {{ $h['games'] }} main, {{ $h['wins'] }}W {{ $hLosses }}L">
                        @if ($h['games'] > 0)
                            <div class="flex flex-col" style="height: {{ round($h['games'] / $maxHour * 100) }}%">
                                <div class="min-h-px rounded-t-sm bg-rose-400/80" style="flex-grow: {{ $hLosses }}"></div>
                                <div class="min-h-px bg-emerald-400/80" style="flex-grow: {{ $h['wins'] }}"></div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="mt-1 grid grid-cols-[repeat(24,minmax(0,1fr))] gap-0.5 text-[10px] text-slate-500">
                @foreach (range(0, 23) as $hour)
                    <span>{{ $hour % 6 === 0 ? sprintf('%02d', $hour) : '' }}</span>
                @endforeach
            </div>
        </div>
    @endif
</section>
