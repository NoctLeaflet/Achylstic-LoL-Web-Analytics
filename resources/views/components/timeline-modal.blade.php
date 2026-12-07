@props(['timeline'])

@php
    $duration = max((int) $timeline['duration'], 60);
    $mmss = fn (int $s) => sprintf('%d:%02d', intdiv($s, 60), $s % 60);
    $diff = $timeline['gold_diff'];
    $max = max(1000, ...array_map('abs', $diff ?: [0]));
    $w = 600;
    $h = 180;
    $mid = $h / 2;
    $points = [];
    foreach ($diff as $minute => $value) {
        $x = count($diff) > 1 ? 30 + $minute / (count($diff) - 1) * ($w - 60) : 30;
        $points[] = round($x, 1).','.round($mid - $value / $max * ($mid - 12), 1);
    }
    $area = $points === [] ? '' : 'M30,'.$mid.' L'.implode(' L', $points).' L'.($w - 30).','.$mid.' Z';
    $line = $points === [] ? '' : 'M'.implode(' L', $points);
    $last = $diff === [] ? 0 : end($diff);
    $ddragon = app(\App\Services\Riot\DataDragonService::class);
    $mapUrl = $ddragon->version() ? 'https://ddragon.leagueoflegends.com/cdn/'.$ddragon->version().'/img/map/map11.png' : null;
    $teamColor = [100 => '#38bdf8', 200 => '#fb7185'];
@endphp

{{-- "Timeline" pop-up: gold lead per minute, objectives taken, the kill feed and where the kills happened. Owned by the match page scope ("timelineOpen"). --}}
<div x-show="timelineOpen" x-cloak
     x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
     x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     @keydown.escape.window="timelineOpen = false" @click.self="timelineOpen = false"
     class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/80 backdrop-blur-sm sm:items-center sm:p-6"
     role="dialog" aria-modal="true" aria-labelledby="timeline-title">
    <div class="relative flex max-h-[94vh] w-full flex-col overflow-hidden rounded-t-2xl border border-slate-700 bg-slate-900 shadow-2xl shadow-black/50 sm:max-w-4xl sm:rounded-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-800 px-4 pb-3 pt-4 sm:px-6">
            <div>
                <h2 id="timeline-title" class="text-lg font-semibold text-white">Timeline</h2>
                <p class="text-xs text-slate-500">Keunggulan gold, objektif yang diambil, dan kill sepanjang match.</p>
            </div>
            <button type="button" @click="timelineOpen = false" aria-label="Tutup"
                    class="shrink-0 rounded-lg border border-slate-700 p-1.5 text-slate-400 outline-none transition hover:border-slate-500 hover:text-white focus-visible:ring-2 focus-visible:ring-sky-400">
                <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15" /></svg>
            </button>
        </div>

        <div class="space-y-4 overflow-y-auto p-4 sm:p-6">
            {{-- Score --}}
            <div class="flex items-center justify-between gap-3 text-sm font-semibold">
                <span class="text-sky-300">Tim Biru · {{ $timeline['blue_kills'] }} kill</span>
                <span class="text-rose-300">{{ $timeline['red_kills'] }} kill · Tim Merah</span>
            </div>

            {{-- Gold lead --}}
            @if ($diff !== [])
                <section aria-label="Selisih gold">
                    <h3 class="mb-1 flex items-baseline justify-between text-sm font-semibold text-white">
                        Selisih gold
                        <span class="text-xs font-medium {{ $last >= 0 ? 'text-sky-300' : 'text-rose-300' }}">akhir: {{ $last >= 0 ? 'Biru' : 'Merah' }} unggul {{ number_format(abs($last), 0, ',', '.') }}</span>
                    </h3>
                    <svg viewBox="0 0 {{ $w }} {{ $h }}" class="w-full rounded-xl border border-slate-800 bg-slate-950/60" role="img" aria-label="Grafik selisih gold per menit">
                        <defs>
                            <clipPath id="tl-up"><rect x="0" y="0" width="{{ $w }}" height="{{ $mid }}" /></clipPath>
                            <clipPath id="tl-down"><rect x="0" y="{{ $mid }}" width="{{ $w }}" height="{{ $mid }}" /></clipPath>
                        </defs>
                        <line x1="30" x2="{{ $w - 30 }}" y1="{{ $mid }}" y2="{{ $mid }}" stroke="#334155" stroke-dasharray="4 4" />
                        <path d="{{ $area }}" fill="#38bdf8" fill-opacity=".35" clip-path="url(#tl-up)" />
                        <path d="{{ $area }}" fill="#fb7185" fill-opacity=".35" clip-path="url(#tl-down)" />
                        <path d="{{ $line }}" fill="none" stroke="#e2e8f0" stroke-width="2" stroke-linejoin="round" />
                        <text x="34" y="14" fill="#38bdf8" font-size="11">+{{ number_format($max, 0, ',', '.') }}</text>
                        <text x="34" y="{{ $h - 5 }}" fill="#fb7185" font-size="11">-{{ number_format($max, 0, ',', '.') }}</text>
                        @foreach (range(0, (int) floor($duration / 300)) as $tick)
                            @php $tx = 30 + min($tick * 300 / $duration, 1) * ($w - 60); @endphp
                            <text x="{{ $tx }}" y="{{ $mid - 4 }}" fill="#64748b" font-size="10" text-anchor="middle">{{ $tick * 5 }}m</text>
                        @endforeach
                    </svg>
                </section>
            @endif

            {{-- Objectives, one row per team on the same time axis --}}
            <section aria-label="Objektif">
                <h3 class="mb-1 text-sm font-semibold text-white">Objektif</h3>
                @if ($timeline['objectives'] === [])
                    <p class="text-sm text-slate-500">Tidak ada objektif yang tercatat.</p>
                @else
                    @foreach ([100 => ['Tim Biru', 'bg-sky-500/10 border-sky-500/30'], 200 => ['Tim Merah', 'bg-rose-500/10 border-rose-500/30']] as $teamId => [$teamName, $tint])
                        <div class="mt-1.5 flex items-center gap-2">
                            <span class="w-16 shrink-0 text-[11px] font-semibold text-slate-400">{{ $teamName }}</span>
                            <div class="relative h-8 flex-1 rounded-lg border {{ $tint }}">
                                @foreach ($timeline['objectives'] as $objective)
                                    @if ($objective['team'] === $teamId)
                                        <span class="absolute top-1/2 -translate-x-1/2 -translate-y-1/2 cursor-default text-base leading-none"
                                              style="left: {{ min(98, max(2, round($objective['seconds'] / $duration * 100, 1))) }}%"
                                              title="{{ $mmss($objective['seconds']) }} · {{ $objective['label'] }}">{{ $objective['emoji'] }}</span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    <ul class="mt-3 grid gap-x-4 gap-y-1 text-xs sm:grid-cols-2">
                        @foreach ($timeline['objectives'] as $objective)
                            @if (! in_array($objective['label'], ['Turret'], true) && ! str_ends_with($objective['label'], 'Turret'))
                                <li class="flex items-center gap-2 text-slate-300">
                                    <span class="w-9 shrink-0 tabular-nums text-slate-500">{{ $mmss($objective['seconds']) }}</span>
                                    <span aria-hidden="true">{{ $objective['emoji'] }}</span>
                                    <span class="{{ $objective['team'] === 100 ? 'text-sky-300' : 'text-rose-300' }}">{{ $objective['team'] === 100 ? 'Biru' : 'Merah' }}</span>
                                    {{ $objective['label'] }}
                                </li>
                            @endif
                        @endforeach
                    </ul>
                    <p class="mt-1 text-[11px] text-slate-500">Turret tampil di baris waktu di atas (arahkan kursor untuk detail).</p>
                @endif
            </section>

            {{-- Kill feed and map --}}
            <section aria-label="Kill" class="grid gap-3 lg:grid-cols-[1.2fr_1fr]">
                <div>
                    <h3 class="mb-1 text-sm font-semibold text-white">Kill ({{ count($timeline['kills']) }})</h3>
                    <ol class="max-h-80 space-y-1 overflow-y-auto pr-1">
                        @foreach ($timeline['kills'] as $kill)
                            <li @class(['flex items-center gap-2 rounded-lg border px-2 py-1 text-xs', 'border-sky-500/30 bg-sky-500/10' => $kill['team'] === 100, 'border-rose-500/30 bg-rose-500/10' => $kill['team'] !== 100])>
                                <span class="w-9 shrink-0 tabular-nums text-slate-400">{{ $mmss($kill['seconds']) }}</span>
                                @if ($kill['killer'])
                                    <x-champion-icon :name="$kill['killer']['champion_name']" :id="$kill['killer']['champion_id']" size="size-6" />
                                    <span class="hidden max-w-24 truncate text-slate-200 sm:inline">{{ $kill['killer']['name'] }}</span>
                                @else
                                    <span class="grid size-6 place-items-center rounded bg-slate-800" title="Eksekusi">🏰</span>
                                @endif
                                <span class="text-slate-500" aria-hidden="true">⚔️</span>
                                @if ($kill['victim'])
                                    <x-champion-icon :name="$kill['victim']['champion_name']" :id="$kill['victim']['champion_id']" size="size-6" />
                                    <span class="min-w-0 flex-1 truncate text-slate-300">{{ $kill['victim']['name'] }}</span>
                                @endif
                                @if ($kill['assists'] > 0)
                                    <span class="shrink-0 text-slate-500" title="{{ $kill['assists'] }} assist">+{{ $kill['assists'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>

                @if ($timeline['has_map'] && $mapUrl)
                    <div>
                        <h3 class="mb-1 text-sm font-semibold text-white">Lokasi kill</h3>
                        <div class="relative mx-auto aspect-square w-full max-w-sm overflow-hidden rounded-xl border border-slate-800 bg-slate-950">
                            <img src="{{ $mapUrl }}" alt="Peta Summoner's Rift" loading="lazy" class="absolute inset-0 size-full object-cover opacity-80">
                            @foreach ($timeline['kills'] as $kill)
                                @if ($kill['x'] > 0 || $kill['y'] > 0)
                                    <span class="absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border border-white/80"
                                          style="left: {{ round(min($kill['x'], 14870) / 14870 * 100, 1) }}%; top: {{ round((1 - min($kill['y'], 14870) / 14870) * 100, 1) }}%; background: {{ $teamColor[$kill['team']] ?? '#94a3b8' }}"
                                          title="{{ $mmss($kill['seconds']) }} · {{ $kill['killer']['name'] ?? 'Eksekusi' }} ➜ {{ $kill['victim']['name'] ?? '' }}"></span>
                                @endif
                            @endforeach
                        </div>
                        <p class="mt-1 text-center text-[11px] text-slate-500"><span class="text-sky-300">●</span> kill Tim Biru · <span class="text-rose-300">●</span> kill Tim Merah</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>