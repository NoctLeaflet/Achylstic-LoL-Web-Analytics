@props(['lanes'])

{{--
    "Lanes" pop-up: the two players of each lane with their scores, a bar that leans towards the
    better one (the difference in points), and the categories each of them won. Clicking a lane
    unfolds the six numbers behind it. Names and tags wrap instead of being cut off. It lives inside
    the Alpine scope of the match page, which owns "lanesOpen".
--}}
<div x-show="lanesOpen" x-cloak
     x-transition:enter="transition duration-200 ease-out"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition duration-150 ease-in"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @keydown.escape.window="lanesOpen = false"
     @click.self="lanesOpen = false"
     class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/80 backdrop-blur-sm sm:items-center sm:p-6"
     role="dialog" aria-modal="true" aria-labelledby="lanes-title">

    <div class="relative flex max-h-[94vh] w-full flex-col overflow-hidden rounded-t-2xl border border-slate-700 bg-slate-900 shadow-2xl shadow-black/50 sm:max-w-4xl sm:rounded-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-800 px-4 pb-3 pt-4 sm:px-6">
            <div>
                <h2 id="lanes-title" class="text-lg font-semibold text-white">Lanes</h2>
                <p class="text-xs text-slate-500">Batang condong ke pemain dengan skor lebih tinggi. Klik sebuah lane untuk melihat angkanya.</p>
            </div>
            <button type="button" @click="lanesOpen = false" aria-label="Tutup"
                    class="shrink-0 rounded-lg border border-slate-700 p-1.5 text-slate-400 outline-none transition hover:border-slate-500 hover:text-white focus-visible:ring-2 focus-visible:ring-sky-400">
                <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15" /></svg>
            </button>
        </div>

        <div class="overflow-y-auto" x-data="{ lane: null }">
            @foreach ($lanes as $lane)
                <div class="border-b border-slate-800/70 bg-gradient-to-r from-sky-500/5 via-transparent to-rose-500/5 last:border-0">
                    <button type="button" @click="lane = lane === '{{ $lane['position'] }}' ? null : '{{ $lane['position'] }}'"
                            :aria-expanded="lane === '{{ $lane['position'] }}'"
                            class="grid w-full grid-cols-[minmax(0,1fr)_5rem_minmax(0,1fr)] items-start gap-2 px-3 py-3 text-left outline-none transition hover:bg-slate-800/40 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-400 sm:grid-cols-[minmax(0,1fr)_11rem_minmax(0,1fr)] sm:items-center sm:gap-4 sm:px-5">
                        @foreach (['blue', 'red'] as $side)
                            @php
                                $player = $lane[$side];
                                $wins = $lane[$side.'_wins'];
                            @endphp
                            <span @class(['flex min-w-0 flex-col gap-1.5 sm:flex-row sm:items-center sm:gap-3', 'order-1 items-start' => $side === 'blue', 'order-3 items-end text-right sm:flex-row-reverse' => $side === 'red'])>
                                <span @class(['flex shrink-0 items-center gap-1.5 sm:gap-3', 'flex-row-reverse' => $side === 'red'])>
                                    <span @class([
                                        'flex size-9 shrink-0 items-center justify-center rounded-lg text-sm font-extrabold tabular-nums sm:size-11 sm:text-base',
                                        'bg-amber-400/15 text-amber-300 ring-1 ring-amber-400/50' => $player['badge'] === 'MVP',
                                        'bg-slate-800 text-white' => $lane['leader'] === $side && $player['badge'] !== 'MVP',
                                        'bg-slate-800/60 text-slate-400' => $lane['leader'] !== $side && $player['badge'] !== 'MVP',
                                    ])>{{ $player['score'] }}</span>
                                    <x-champion-icon :name="$player['champion_name']" :id="$player['champion_id']" size="size-9 sm:size-11" class="ring-2 {{ $side === 'blue' ? '!ring-sky-400/70' : '!ring-rose-400/70' }}" />
                                </span>
                                <span class="min-w-0 max-w-full">
                                    <span class="block break-words text-sm font-semibold leading-tight text-white">{{ $player['name'] }}</span>
                                    <span @class(['mt-1 flex flex-wrap gap-1', 'justify-end' => $side === 'red'])>
                                        @forelse ($wins as $tag)
                                            <span class="rounded bg-violet-500/15 px-1.5 py-px text-[10.5px] font-semibold text-violet-200">{{ $tag }}</span>
                                        @empty
                                            <span class="text-[11px] text-slate-500">No stat wins</span>
                                        @endforelse
                                    </span>
                                </span>
                            </span>
                        @endforeach

                        <span class="order-2 block text-center">
                            <span class="block text-[0.65rem] font-bold uppercase tracking-widest text-slate-400">{{ $lane['label'] }}</span>
                            <span class="relative mt-1.5 block h-2 rounded-full bg-slate-800" role="img"
                                  aria-label="{{ $lane['label'] }}: {{ $lane['leader'] === null ? 'seimbang' : ($lane['leader'] === 'blue' ? $lane['blue']['name'] : $lane['red']['name']).' unggul '.abs($lane['diff']).' poin' }}">
                                <span class="absolute inset-y-0 left-1/2 w-px bg-slate-600" aria-hidden="true"></span>
                                @if ($lane['leader'] === 'blue')
                                    <span class="absolute inset-y-0 right-1/2 rounded-l-full bg-gradient-to-l from-sky-400 to-indigo-500" style="width: {{ $lane['width'] / 2 }}%"></span>
                                @elseif ($lane['leader'] === 'red')
                                    <span class="absolute inset-y-0 left-1/2 rounded-r-full bg-gradient-to-r from-rose-400 to-fuchsia-500" style="width: {{ $lane['width'] / 2 }}%"></span>
                                @else
                                    <span class="absolute left-1/2 top-1/2 size-2 -translate-x-1/2 -translate-y-1/2 rounded-full bg-slate-400"></span>
                                @endif
                            </span>
                            <span class="mt-1 block text-xs font-semibold tabular-nums text-slate-300">
                                @if ($lane['leader'] === 'blue')
                                    &blacktriangleleft; +{{ abs($lane['diff']) }}
                                @elseif ($lane['leader'] === 'red')
                                    +{{ abs($lane['diff']) }} &blacktriangleright;
                                @else
                                    Even
                                @endif
                            </span>
                            <span class="block text-slate-500 transition" :class="lane === '{{ $lane['position'] }}' && 'rotate-180'" aria-hidden="true">▾</span>
                        </span>
                    </button>

                    <div x-show="lane === '{{ $lane['position'] }}'" x-cloak class="space-y-2 px-3 pb-3 sm:px-5">
                        @foreach ($lane['rows'] as $row)
                            <div>
                                <p class="grid grid-cols-[1fr_auto_1fr] gap-2 text-xs tabular-nums">
                                    <span class="{{ $row['winner'] === 'blue' ? 'font-bold text-sky-300' : 'text-slate-400' }}">{{ $row['blue'] }}</span>
                                    <span class="text-[11px] uppercase tracking-wide text-slate-500">{{ $row['label'] }}</span>
                                    <span class="text-right {{ $row['winner'] === 'red' ? 'font-bold text-rose-300' : 'text-slate-400' }}">{{ $row['red'] }}</span>
                                </p>
                                <div class="mt-0.5 grid grid-cols-2 gap-1" aria-hidden="true">
                                    <span class="flex h-1.5 justify-end overflow-hidden rounded-full bg-slate-800"><span class="rounded-full bg-sky-400" style="width: {{ $row['blue_pct'] }}%"></span></span>
                                    <span class="flex h-1.5 overflow-hidden rounded-full bg-slate-800"><span class="rounded-full bg-rose-400" style="width: {{ $row['red_pct'] }}%"></span></span>
                                </div>
                            </div>
                        @endforeach
                        <button type="button" @click="lanesOpen = false; openMatchup('{{ $lane['position'] }}', $event)"
                                class="mx-auto block rounded-lg border border-sky-500/40 bg-sky-500/10 px-3 py-1.5 text-xs font-medium text-sky-300 hover:bg-sky-500/20">Lihat grafik radar {{ $lane['label'] }}</button>
                    </div>
                </div>
            @endforeach

            <p class="px-5 py-3 text-center text-xs text-slate-500">KP = kill participation, DMG = damage per menit. Kategori dihitung dari enam angka: KDA, KP, DMG, Gold, CS, dan Vision per menit.</p>
        </div>
    </div>
</div>
