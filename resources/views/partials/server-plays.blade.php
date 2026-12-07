{{-- "When the Server Plays": a weekday x hour heatmap and a per-hour bar chart, in WIB. Fits the side column. --}}
@php
    $activityDays = \App\Services\Stats\ServerActivity::DAYS;
    $maxHour = max(collect($serverActivity['hours'])->max('games'), 1);
    $busiest = $serverActivity['busiest'];
    $hourLabel = fn (int $h) => sprintf('%02d.00', $h);
    $slot = fn (int $h) => sprintf('%02d.00', $h)."\u{2013}".sprintf('%02d.00', ($h + 1) % 24);
    $wins = collect($serverActivity['hours'])->sum('wins');
@endphp

<section aria-labelledby="server-plays"
         x-data="{
             tip: null,
             show(el, data) {
                 const r = el.getBoundingClientRect();
                 const above = r.top > 150;
                 this.tip = { ...data, x: Math.min(Math.max(r.left + r.width / 2, 112), window.innerWidth - 112), y: above ? r.top - 8 : r.bottom + 8, above };
             },
             hide() { this.tip = null; },
         }"
         @scroll.window="hide()" @keydown.escape.window="hide()">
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
                                <span class="h-4 rounded-sm bg-slate-800/50"></span>
                            @else
                                @php $cellTip = ['title' => $dayLabel.' '.$slot($hour), 'games' => $cell['games'], 'wins' => $cell['wins'], 'losses' => $losses]; @endphp
                                <span class="h-4 cursor-pointer rounded-sm" style="background-color: rgba({{ $rgb }}, {{ $alpha }})" tabindex="0"
                                      aria-label="{{ $dayLabel }} {{ $hourLabel($hour) }}: {{ $cell['games'] }} main, {{ $cell['wins'] }} menang, {{ $losses }} kalah"
                                      @mouseenter="show($el, @js($cellTip))" @focus="show($el, @js($cellTip))" @click="show($el, @js($cellTip))"
                                      @mouseleave="hide()" @blur="hide()"></span>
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
                    @php $hourTip = ['title' => $slot($hour)."\u{00A0}\u{00B7} semua hari", 'games' => $h['games'], 'wins' => $h['wins'], 'losses' => $hLosses]; @endphp
                    <div class="flex h-32 cursor-pointer flex-col justify-end rounded-sm hover:bg-slate-800/60 focus-visible:bg-slate-800/60" tabindex="0"
                         aria-label="{{ $hourLabel($hour) }}: {{ $h['games'] }} main, {{ $h['wins'] }} menang, {{ $hLosses }} kalah"
                         @mouseenter="show($el, @js($hourTip))" @focus="show($el, @js($hourTip))" @click="show($el, @js($hourTip))"
                         @mouseleave="hide()" @blur="hide()">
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

    {{-- One tooltip for the heatmap and the bars: wins, losses and winrate of the hovered slot. --}}
    <div x-show="tip" x-cloak x-transition.opacity.duration.100ms role="tooltip"
         class="pointer-events-none fixed z-50 w-56 rounded-xl border border-slate-700 bg-slate-950/95 p-3 shadow-2xl backdrop-blur"
         :style="`left: ${tip?.x}px; top: ${tip?.y}px; transform: translate(-50%, ${tip?.above ? '-100%' : '0'})`">
        <p class="text-sm font-bold text-white" x-text="tip?.title"></p>
        <template x-if="tip && tip.games > 0">
            <div>
                <p class="mt-0.5 text-sm text-slate-300"><span x-text="tip.games"></span> main</p>
                <div class="mt-2 flex h-2 overflow-hidden rounded-full bg-slate-800">
                    <i class="block h-full bg-emerald-400" :style="`width: ${tip.wins / tip.games * 100}%`"></i>
                    <i class="block h-full bg-rose-400" :style="`width: ${tip.losses / tip.games * 100}%`"></i>
                </div>
                <div class="mt-1.5 grid grid-cols-3 text-center">
                    <span><b class="block text-emerald-300" x-text="tip.wins"></b><small class="text-[10.5px] text-slate-400">Menang</small></span>
                    <span><b class="block text-rose-300" x-text="tip.losses"></b><small class="text-[10.5px] text-slate-400">Kalah</small></span>
                    <span><b class="block text-white" x-text="Math.round(tip.wins / tip.games * 100) + '%'"></b><small class="text-[10.5px] text-slate-400">Winrate</small></span>
                </div>
            </div>
        </template>
        <p x-show="tip && tip.games === 0" class="mt-0.5 text-sm text-slate-400">Belum ada main.</p>
    </div>
</section>
