@props(['timeline'])

@php
    $players = $timeline['players'];
    $events = $timeline['events'];
    $last = $timeline['last_minute'];
    $diff = $timeline['gold_diff'];
    $mmss = fn (int $s) => sprintf('%d:%02d', intdiv($s, 60), $s % 60);
    $at = fn (int $minute) => round(min($minute, $last) / $last * 100, 2);

    $ddragon = app(\App\Services\Riot\DataDragonService::class);
    $mapUrl = $ddragon->version() ? 'https://ddragon.leagueoflegends.com/cdn/'.$ddragon->version().'/img/map/map11.png' : null;
    $showMap = $timeline['has_map'] && $mapUrl;

    $payload = [
        'last' => $last,
        'diff' => $diff,
        'positions' => $timeline['positions'],
        'events' => array_map(fn (array $event) => [
            'm' => min($event['minute'], $last),
            'type' => $event['type'],
            'ids' => array_values(array_unique(array_filter([$event['actor'], $event['victim'], ...$event['assists']]))),
            'spot' => $event['spot'],
        ], $events),
    ];

    // Gold chart: viewBox 1000 x 160, the middle line is an even game.
    $max = max(1000, ...array_map('abs', $diff ?: [0]));
    $points = array_map(fn (int $minute, int $value) => round(min($minute, $last) / $last * 1000, 1).','.round(80 - $value / $max * 72, 1), array_keys($diff), $diff);
    $line = $points === [] ? '' : 'M'.implode(' L', $points);
    $area = $points === [] ? '' : 'M0,80 L'.implode(' L', $points).' L'.round(min(count($diff) - 1, $last) / $last * 1000, 1).',80 Z';

    // Objective logos under the chart, stacked when several fall in the same minute.
    $stacks = [];
    $marks = [];
    foreach ($events as $index => $event) {
        if ($event['icon'] === null) {
            continue;
        }
        $minute = min($event['minute'], $last);
        $marks[] = ['index' => $index, 'minute' => $minute, 'level' => $stacks[$minute] ?? 0] + $event;
        $stacks[$minute] = ($stacks[$minute] ?? 0) + 1;
    }
    $stripHeight = max(1, ...array_values($stacks ?: [1])) * 1.25;

    // "Infernal Drake oleh Raka", for the tooltips on the map and under the chart.
    $by = fn (array $event) => $event['label'].match (true) {
        isset($players[$event['actor']]) => ' oleh '.$players[$event['actor']]['name'],
        $event['minions'] => ' oleh minion',
        default => '',
    };

    $ring = [100 => '!ring-sky-400', 200 => '!ring-rose-400'];
    $text = [100 => 'text-sky-300', 200 => 'text-rose-300'];
@endphp

<section class="mt-4" aria-labelledby="timeline-title" x-data="matchTimeline(@js($payload))">
    <h2 id="timeline-title" class="sr-only">Timeline</h2>

    {{-- Filters and the current minute --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-300">
            @foreach (['kill' => 'Kill', 'tower' => 'Turret', 'monster' => 'Monster'] as $key => $label)
                <label class="flex cursor-pointer items-center gap-1.5">
                    <input type="checkbox" x-model="filters.{{ $key }}" @change="focus = null" class="size-4 accent-sky-500">
                    {{ $label }}
                </label>
            @endforeach
        </div>
        <p class="text-sm tabular-nums text-slate-400">
            Menit <b class="text-white" x-text="minute">0</b>
            @if ($diff !== [])
                <span class="text-slate-600">·</span> <span x-text="goldText(minute)"></span>
            @endif
        </p>
    </div>

    <div @class(['mt-3 grid gap-3', 'lg:grid-cols-[10rem_minmax(0,1fr)_minmax(0,1fr)]' => $showMap, 'lg:grid-cols-[10rem_minmax(0,1fr)]' => ! $showMap])>
        {{-- Players: click one to follow only that champion --}}
        <div class="grid grid-cols-2 content-start gap-1.5 lg:grid-cols-1" role="group" aria-label="Pilih pemain">
            @foreach ([100, 200] as $teamId)
                <div class="space-y-1">
                    @foreach (array_filter($players, fn (array $p) => $p['team'] === $teamId) as $p)
                        <button type="button" @click="select({{ $p['id'] }})" :aria-pressed="player === {{ $p['id'] }}"
                                :class="player === {{ $p['id'] }} ? '{{ $teamId === 100 ? 'border-sky-400 bg-sky-500/20' : 'border-rose-400 bg-rose-500/20' }}' : (player === null ? 'border-slate-800' : 'border-slate-800 opacity-50')"
                                class="flex w-full items-center gap-2 rounded-lg border bg-slate-900/50 p-1 text-left outline-none transition hover:border-slate-600 focus-visible:ring-2 focus-visible:ring-sky-400">
                            <x-champion-icon :name="$p['champion_name']" :id="$p['champion_id']" size="size-7" />
                            <span class="min-w-0 truncate text-xs font-medium {{ $text[$teamId] ?? 'text-slate-200' }}">{{ $p['name'] }}</span>
                        </button>
                    @endforeach
                </div>
            @endforeach
        </div>

        @if ($showMap)
            <div>
                <div class="relative mx-auto aspect-square w-full max-w-md overflow-hidden rounded-xl border border-slate-800 bg-slate-950">
                    <img src="{{ $mapUrl }}" alt="Peta Summoner's Rift" loading="lazy" class="absolute inset-0 size-full object-cover opacity-70">

                    {{-- Route of the chosen player: a line through where they stood each minute --}}
                    <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="pointer-events-none absolute inset-0 z-[5] size-full" aria-hidden="true" x-show="player !== null && route().length > 1" x-cloak>
                        <polyline :points="routeLine()" fill="none" stroke="#fff" stroke-width="0.7" stroke-linejoin="round" stroke-linecap="round" stroke-opacity=".85" vector-effect="non-scaling-stroke" style="stroke-width:2px"/>
                        <template x-for="(spot, i) in route()" :key="i">
                            <circle :cx="spot[0]" :cy="spot[1]" r="0.9" fill="#2dd4bf" stroke="#0f172a" stroke-width="0.3"/>
                        </template>
                    </svg>

                    @foreach ($events as $index => $event)
                        @continue($event['spot'] === null)
                        <button type="button" x-show="onMap({{ $index }})" x-cloak @click="pick({{ $index }})"
                                class="absolute z-10 -translate-x-1/2 -translate-y-1/2" style="left: {{ $event['spot'][0] }}%; top: {{ $event['spot'][1] }}%"
                                title="{{ $mmss($event['seconds']) }} · {{ $event['type'] === 'kill' ? ($players[$event['actor']]['name'] ?? 'Eksekusi').' membunuh '.($players[$event['victim']]['name'] ?? '') : $by($event) }}">
                            @if ($event['icon'])
                                <img src="{{ $event['icon'] }}" alt="{{ $event['label'] }}" class="size-7 object-contain drop-shadow-[0_1px_2px_rgba(0,0,0,.9)]">
                            @else
                                <span class="grid size-4 place-items-center rounded-full border border-white/80 text-[9px] font-bold text-white {{ $event['team'] === 100 ? 'bg-sky-500' : 'bg-rose-500' }}">✕</span>
                            @endif
                        </button>
                    @endforeach

                    @foreach ($players as $p)
                        <button type="button" x-show="spot({{ $p['id'] }})" x-cloak :style="place(spot({{ $p['id'] }}))" @click="select({{ $p['id'] }})"
                                class="absolute z-20 -translate-x-1/2 -translate-y-1/2 transition-all duration-500" title="{{ $p['name'] }} ({{ $p['champion_name'] }})">
                            <x-champion-icon :name="$p['champion_name']" :id="$p['champion_id']" size="size-7" class="!rounded-full !ring-2 {{ $ring[$p['team']] ?? '' }}" />
                        </button>
                    @endforeach
                </div>
                @if ($timeline['positions'] === [])
                    <p class="mt-1 text-center text-[11px] text-slate-500">Posisi champion per menit dan pelaku objektif belum tersimpan untuk match ini, jadi champion hanya muncul di lokasi kejadian yang diketahui. Datanya dilengkapi otomatis.</p>
                @endif
            </div>
        @endif

        {{-- Event feed --}}
        <ol x-ref="feed" class="relative max-h-[28rem] space-y-1 overflow-y-auto rounded-xl border border-slate-800 bg-slate-900/50 p-2">
            @foreach ($events as $index => $event)
                @php
                    $actor = $players[$event['actor']] ?? null;
                    $victim = $players[$event['victim']] ?? null;
                @endphp
                <li data-event="{{ $index }}" x-show="listed({{ $index }})">
                    <div role="button" tabindex="0" @click="pick({{ $index }})" @keydown.enter="pick({{ $index }})"
                         :class="focus === {{ $index }} ? 'ring-2 ring-amber-300' : (minute === {{ min($event['minute'], $last) }} ? 'bg-slate-800' : 'bg-slate-950/40')"
                         @class(['flex cursor-pointer items-center gap-2 rounded-lg border-l-4 py-1.5 pl-2 pr-2 text-xs outline-none transition hover:bg-slate-800 focus-visible:ring-2 focus-visible:ring-sky-400', 'border-sky-400' => $event['team'] === 100, 'border-rose-400' => $event['team'] !== 100])>
                        <span class="w-9 shrink-0 tabular-nums text-slate-500">{{ $mmss($event['seconds']) }}</span>

                        @if ($event['type'] === 'kill')
                            @if ($actor)
                                <x-champion-icon :name="$actor['champion_name']" :id="$actor['champion_id']" size="size-7" class="!rounded-full" />
                            @else
                                <img src="{{ \App\Services\Stats\MatchTimeline::icon('turret', $event['team']) }}" alt="Eksekusi" class="size-7 object-contain">
                            @endif
                            <span class="min-w-0 flex-1 leading-tight">
                                <span class="block truncate">
                                    @if ($actor)
                                        <button type="button" @click.stop="select({{ $actor['id'] }})" class="font-semibold hover:underline {{ $text[$actor['team']] ?? '' }}">{{ $actor['name'] }}</button>
                                    @else
                                        <span class="text-slate-300">Eksekusi</span>
                                    @endif
                                    <span class="text-slate-500">membunuh</span>
                                    @if ($victim)
                                        <button type="button" @click.stop="select({{ $victim['id'] }})" class="font-semibold hover:underline {{ $text[$victim['team']] ?? '' }}">{{ $victim['name'] }}</button>
                                    @endif
                                </span>
                                @if ($event['first'] || $event['assists'] !== [])
                                    <span class="mt-0.5 flex items-center gap-1">
                                        @if ($event['first'])
                                            <span class="rounded bg-amber-500/20 px-1 text-[10px] font-bold uppercase text-amber-300">First Blood</span>
                                        @endif
                                        @if ($event['assists'] !== [])
                                            <span class="text-[10px] text-slate-500">assist</span>
                                            @foreach ($event['assists'] as $id)
                                                <x-champion-icon :name="$players[$id]['champion_name']" :id="$players[$id]['champion_id']" size="size-4" class="!rounded-full !text-[8px]" />
                                            @endforeach
                                        @endif
                                    </span>
                                @endif
                            </span>
                            @if ($victim)
                                <x-champion-icon :name="$victim['champion_name']" :id="$victim['champion_id']" size="size-7" class="!rounded-full opacity-60 grayscale" />
                            @endif
                        @else
                            <img src="{{ $event['icon'] }}" alt="" class="size-7 object-contain">
                            <span class="min-w-0 flex-1 leading-tight">
                                <span class="block truncate">
                                    <span class="font-semibold text-slate-100">{{ $event['label'] }}</span>
                                    <span class="{{ $text[$event['team']] ?? 'text-slate-400' }}">· {{ $event['team'] === 100 ? 'Biru' : 'Merah' }}</span>
                                </span>
                                {{-- Who took it --}}
                                @if ($actor)
                                    <span class="mt-0.5 flex items-center gap-1">
                                        <span class="text-[10px] text-slate-500">{{ $event['type'] === 'tower' ? 'dihancurkan' : 'di-kill' }}</span>
                                        <button type="button" @click.stop="select({{ $actor['id'] }})" class="truncate font-semibold hover:underline {{ $text[$actor['team']] ?? '' }}">{{ $actor['name'] }}</button>
                                    </span>
                                @elseif ($event['minions'])
                                    <span class="mt-0.5 block text-[10px] text-slate-500">dihancurkan minion</span>
                                @endif
                            </span>
                            @if ($actor)
                                <x-champion-icon :name="$actor['champion_name']" :id="$actor['champion_id']" size="size-7" class="!rounded-full" />
                            @endif
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>

    {{-- Gold lead, objectives per minute and the slider, all on the same time axis --}}
    <div class="mt-3 rounded-xl border border-slate-800 bg-slate-900/50 px-4 py-3">
        @if ($diff !== [])
            <h3 class="flex justify-between text-xs font-semibold uppercase tracking-wide text-slate-400">
                Selisih gold
                <span class="font-medium normal-case text-slate-500">skala ±{{ number_format($max, 0, ',', '.') }}</span>
            </h3>
            <div class="relative mt-2 cursor-pointer" @mousemove="hover = minuteAt($event)" @mouseleave="hover = null" @click="go(minuteAt($event))">
                <svg viewBox="0 0 1000 160" preserveAspectRatio="none" class="h-32 w-full" role="img" aria-label="Grafik selisih gold per menit">
                    <defs>
                        <clipPath id="tl-up"><rect x="0" y="0" width="1000" height="80" /></clipPath>
                        <clipPath id="tl-down"><rect x="0" y="80" width="1000" height="80" /></clipPath>
                    </defs>
                    <line x1="0" x2="1000" y1="80" y2="80" stroke="#334155" stroke-dasharray="4 4" vector-effect="non-scaling-stroke" />
                    <path d="{{ $area }}" fill="#38bdf8" fill-opacity=".3" clip-path="url(#tl-up)" />
                    <path d="{{ $area }}" fill="#fb7185" fill-opacity=".3" clip-path="url(#tl-down)" />
                    <path d="{{ $line }}" fill="none" stroke="#38bdf8" stroke-width="2" vector-effect="non-scaling-stroke" clip-path="url(#tl-up)" />
                    <path d="{{ $line }}" fill="none" stroke="#fb7185" stroke-width="2" vector-effect="non-scaling-stroke" clip-path="url(#tl-down)" />
                </svg>
                <span class="pointer-events-none absolute inset-y-0 w-px bg-amber-300" :style="`left: ${minute / last * 100}%`"></span>
                <span x-show="hover !== null" x-cloak class="pointer-events-none absolute top-0 -translate-x-1/2 whitespace-nowrap rounded-md border border-slate-700 bg-slate-950 px-2 py-1 text-[11px] text-slate-100"
                      :style="{ left: `clamp(4.5rem, ${(hover ?? 0) / last * 100}%, calc(100% - 4.5rem))` }" x-text="`${hover}m · ${goldText(hover ?? 0)}`"></span>
            </div>
        @endif

        <input type="range" min="0" max="{{ $last }}" step="1" :value="minute" @input="stop(); go($event.target.value)"
               aria-label="Menit ke" class="mt-2 block w-full accent-amber-400">
        <div class="relative h-4 text-[10px] tabular-nums text-slate-500" aria-hidden="true">
            @foreach (range(0, $last, 5) as $tick)
                <span class="absolute -translate-x-1/2" style="left: {{ $at($tick) }}%">{{ $tick }}m</span>
            @endforeach
        </div>

        <div class="relative mt-1" style="height: {{ $stripHeight }}rem">
            @foreach ($marks as $mark)
                <button type="button" @click="pick({{ $mark['index'] }}); scrollFeed({{ $mark['index'] }})"
                        class="absolute -translate-x-1/2 rounded outline-none transition hover:scale-150 focus-visible:ring-2 focus-visible:ring-amber-300"
                        style="left: {{ $at($mark['minute']) }}%; top: {{ $mark['level'] * 1.25 }}rem"
                        title="{{ $mmss($mark['seconds']) }} · {{ $by($mark) }} ({{ $mark['team'] === 100 ? 'Biru' : 'Merah' }})">
                    <img src="{{ $mark['icon'] }}" alt="{{ $mark['label'] }}" class="size-5 object-contain">
                </button>
            @endforeach
        </div>

        <div class="mt-2 flex items-center justify-center gap-2 text-sm">
            <button type="button" @click="step(-1)" class="rounded-lg border border-slate-700 px-3 py-1 text-slate-300 hover:border-slate-500 hover:text-white" aria-label="Kejadian sebelumnya">⏮</button>
            <button type="button" @click="play()" class="min-w-24 rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-1 font-medium text-amber-300 hover:bg-amber-500/20" x-text="playing ? '⏸ Jeda' : '▶ Putar'">▶ Putar</button>
            <button type="button" @click="step(1)" class="rounded-lg border border-slate-700 px-3 py-1 text-slate-300 hover:border-slate-500 hover:text-white" aria-label="Kejadian berikutnya">⏭</button>
        </div>
    </div>
</section>
