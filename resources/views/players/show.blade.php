@extends('layouts.app')

@section('title', $player->name.' · '.config('app.name'))
@section('description', $player->name.' ('.$player->riot_id.'): '.($current ? \App\Services\Stats\RankScore::label($current->tier, $current->rank, $current->league_points).' di '.$headerQueue->label().', ' : '').'statistik, grafik LP, dan match terakhir.')

{{-- The "v" changes every hour so chat apps pick up a fresh picture --}}
@section('image', route('og.player', ['player' => $player, 'v' => now()->format('YmdH')]))

@section('width', 'max-w-[78rem]')

@section('content')
  {{-- One Alpine scope for the page: "panel" is the open pop-up (mastery, achievements, coach) or null. ?panel=mastery opens it right away. --}}
  <div x-data="{ panel: ['mastery', 'achievements', 'coach', 'champlevel', 'finder'].includes(new URLSearchParams(location.search).get('panel')) ? new URLSearchParams(location.search).get('panel') : null }"
       x-effect="document.body.classList.toggle('overflow-hidden', panel !== null)">
    <x-back-link :fallback="route('leaderboard', ['queue' => $headerQueue->slug()])" />

    @php
        $ddragon = app(\App\Services\Riot\DataDragonService::class);
        $tierColor = \App\Services\Stats\RankScore::color($current?->tier);
        $ranked = $current ? $current->wins + $current->losses : 0;
        $rankWinrate = $ranked > 0 ? (int) round($current->wins / $ranked * 100) : 0;
        // Apex tiers have no 100 LP ladder, so they get no progress bar.
        $showBar = $current && ! in_array(strtoupper($current->tier), ['MASTER', 'GRANDMASTER', 'CHALLENGER'], true);
        $heroChampion = $topChampions[0] ?? $form->first();
    @endphp

    {{-- Hero: the favourite champion behind the name, the rank on the right --}}
    <div class="relative mt-3 overflow-hidden rounded-3xl border bg-slate-900" style="border-color:color-mix(in srgb, {{ $tierColor }} 55%, #1e293b)">
        @if ($heroChampion)
            <img src="{{ $ddragon->championSplash($heroChampion['champion_name'], $heroChampion['champion_id']) }}" alt=""
                 class="absolute inset-0 size-full object-cover object-[center_20%] opacity-60">
        @endif
        <span class="absolute inset-0" aria-hidden="true" style="background:linear-gradient(90deg,#0b1020f2 22%,#0b102066 62%,#0b1020b8)"></span>

        <div class="relative grid items-center gap-4 p-4 sm:p-6 lg:grid-cols-[minmax(0,1fr)_auto]">
            <div class="flex min-w-0 items-center gap-4">
                <x-profile-icon :player="$player" size="size-18 sm:size-24" class="ring-4!" style="--tw-ring-color:{{ $tierColor }};box-shadow:0 0 26px -2px {{ $tierColor }},0 0 0 4px {{ $tierColor }}" />
                <div class="min-w-0">
                    <h1 class="truncate text-2xl font-bold tracking-tight text-white sm:text-3xl">{{ $player->name }}</h1>
                    <p class="truncate text-sm text-slate-300">
                        {{ $player->riot_id }}
                        @if ($player->summoner_level)
                            <span class="text-slate-500">·</span> Level {{ $player->summoner_level }}
                        @endif
                        <span class="text-slate-500">·</span> {{ strtoupper($player->platform) }}
                    </p>
                    <div class="mt-2 flex flex-wrap items-center gap-1.5 text-[11px] font-bold text-slate-100">
                        @if ($liveGame)
                            <x-live-badge :game="$liveGame" />
                        @endif
                        @if (count($roles) > 0)
                            <span class="rounded-full border border-white/20 bg-slate-950/70 px-2.5 py-0.5">🧭 Main {{ $roles[0]['label'] }}</span>
                        @endif
                        @if ($streak && $streak['length'] >= 2)
                            <span class="rounded-full border border-white/20 bg-slate-950/70 px-2.5 py-0.5">{{ $streak['win'] ? '🔥' : '🧊' }} {{ $streak['length'] }} {{ $streak['win'] ? 'menang' : 'kalah' }} beruntun</span>
                        @endif
                        @if ($challengeBadges !== [])
                            <a href="{{ route('challenges') }}" class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full border border-amber-500/50 bg-amber-950/70 px-2.5 py-0.5 text-amber-300">🏅 {{ array_sum($challengeBadges) }} lencana</span>
                                <x-challenge-badges :badges="$challengeBadges" />
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            @if ($current)
                <div class="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-x-4 rounded-2xl border bg-slate-950/80 px-4 py-3 lg:min-w-72" style="border-color:{{ $tierColor }}">
                    <div class="grid size-19 place-items-center rounded-full" style="background:conic-gradient(#34d399 0 {{ $rankWinrate }}%,#334155 0)"
                         title="{{ $rankWinrate }}% menang di {{ $headerQueue->label() }}">
                        <div class="grid size-15 place-content-center rounded-full bg-slate-900 text-center leading-tight">
                            <span class="text-base font-black tabular-nums text-white">{{ $rankWinrate }}%</span>
                            <span class="text-[9px] font-semibold text-slate-400">menang</span>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-xl font-bold" style="color:{{ $tierColor }}">{{ \App\Services\Stats\RankScore::tierLabel($current->tier, $current->rank) }}</p>
                        <p class="text-xs tabular-nums text-slate-300">{{ $current->league_points }} LP · {{ $current->wins }}W {{ $current->losses }}L</p>
                        {{-- Only Solo/Duo and Flex have a rank; other game modes show the Solo/Duo one. --}}
                        <p class="text-xs text-slate-500">{{ $headerQueue->label() }}</p>
                        @if ($showBar)
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-white/10" title="{{ $current->league_points }} dari 100 LP">
                                <div class="h-full rounded-full" style="width:{{ min(max($current->league_points, 0), 100) }}%;background:{{ $tierColor }}"></div>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <span class="justify-self-start rounded-2xl border border-slate-700 bg-slate-950/80 px-4 py-3 text-sm text-slate-400">Unranked di {{ $headerQueue->label() }}</span>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 lg:col-span-2">
                {{-- Menu: opens the pop-ups at the end of this page --}}
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('players.recap', $player) }}" style="--fx:#34d399"
                       class="fx-lift inline-flex items-center gap-2 rounded-xl border border-emerald-500/60 bg-emerald-950/80 px-3.5 py-2 text-sm font-bold text-emerald-200 outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        <span aria-hidden="true">📊</span> Rekap season
                    </a>
                    <button type="button" @click="panel = 'mastery'" style="--fx:#fbbf24"
                            class="fx-lift inline-flex items-center gap-2 rounded-xl border border-amber-500/60 bg-amber-950/80 px-3.5 py-2 text-sm font-bold text-amber-200 outline-none focus-visible:ring-2 focus-visible:ring-amber-400">
                        <span aria-hidden="true">⭐</span> Mastery
                    </button>
                    <button type="button" @click="panel = 'achievements'" style="--fx:#a78bfa"
                            class="fx-lift inline-flex items-center gap-2 rounded-xl border border-violet-500/60 bg-violet-950/80 px-3.5 py-2 text-sm font-bold text-violet-200 outline-none focus-visible:ring-2 focus-visible:ring-violet-400">
                        <span aria-hidden="true">🏆</span> Achievement
                        <span class="rounded-full bg-violet-500/25 px-1.5 text-xs tabular-nums">{{ collect($achievements)->whereNotNull('earned_at')->count() }}/{{ count($achievements) }}</span>
                    </button>
                    <button type="button" @click="panel = 'champlevel'" style="--fx:#34d399"
                            class="fx-lift inline-flex items-center gap-2 rounded-xl border border-emerald-500/60 bg-emerald-950/80 px-3.5 py-2 text-sm font-bold text-emerald-200 outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                        <span aria-hidden="true">🎯</span> Champion vs level
                    </button>
                    <button type="button" @click="panel = 'finder'" style="--fx:#38bdf8"
                            class="fx-lift inline-flex items-center gap-2 rounded-xl border border-sky-500/60 bg-sky-950/80 px-3.5 py-2 text-sm font-bold text-sky-200 outline-none focus-visible:ring-2 focus-visible:ring-sky-400">
                        <span aria-hidden="true">🔎</span> Cari Champion
                    </button>
                    <button type="button" @click="panel = 'coach'" style="--fx:#818cf8"
                            class="fx-lift inline-flex items-center gap-2 rounded-xl border border-indigo-400/60 bg-indigo-950/80 px-3.5 py-2 text-sm font-bold text-indigo-200 outline-none focus-visible:ring-2 focus-visible:ring-indigo-400">
                        <span aria-hidden="true">📣</span> Saran Pelatih
                        @if (count($coach['weaknesses']) > 0)
                            <span class="rounded-full bg-indigo-400 px-1.5 text-xs font-black tabular-nums text-slate-950" title="{{ count($coach['weaknesses']) }} hal perlu diperbaiki">{{ count($coach['weaknesses']) }}</span>
                        @endif
                    </button>
                </div>
                {{-- Mode filter on the left, the player's tags on the right --}}
                <div class="flex w-full flex-wrap items-center justify-between gap-3">
                    <x-queue-toggle :queue="$queue" :options="$queueOptions" all />
                    <x-player-tags :tags="$tags" />
                </div>
            </div>
        </div>
    </div>

    {{-- Jokes about the player --}}
    @if (count($quips) > 0)
        <section class="mt-4 space-y-2" aria-label="Celetukan">
            @foreach ($quips as $joke)
                <x-quip :joke="$joke" />
            @endforeach
        </section>
    @endif

    {{-- The latest results, newest first --}}
    @if ($form->isNotEmpty())
        <section class="mt-6" aria-labelledby="form-heading">
            <h2 id="form-heading" class="mb-3 flex flex-wrap items-baseline gap-x-2 text-lg font-bold text-white">
                🎞️ {{ $form->count() }} game terakhir
                <span class="text-xs font-medium text-slate-500">terbaru di kiri · {{ $form->where('win', true)->count() }}W {{ $form->where('win', false)->count() }}L</span>
            </h2>
            <div class="fx-rise grid grid-cols-5 gap-1.5 sm:gap-2 lg:grid-cols-10">
                @foreach ($form as $game)
                    @php $color = $game['win'] ? '#34d399' : '#fb7185'; @endphp
                    <a href="{{ route('matches.show', $game['match_id']) }}" style="--fx:{{ $color }}"
                       title="{{ $game['champion_name'] }} · {{ $game['queue'] }}"
                       class="fx-lift flex flex-col items-center rounded-xl border border-slate-800 bg-slate-900 px-1 py-2">
                        <x-champion-icon :name="$game['champion_name']" :id="$game['champion_id']" size="size-10" class="rounded-full! ring-3!" style="--tw-ring-color:{{ $color }};box-shadow:0 0 0 3px {{ $color }}" />
                        <span class="mt-1.5 text-[11px] font-black" style="color:{{ $color }}">{{ $game['win'] ? 'WIN' : 'LOSE' }}</span>
                        <span class="text-[10px] tabular-nums text-slate-400">{{ $game['kills'] }}/{{ $game['deaths'] }}/{{ $game['assists'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Averages, each against the average player of the group --}}
    <section class="mt-6" aria-labelledby="stats-heading">
        <h2 id="stats-heading" class="mb-3 flex flex-wrap items-baseline gap-x-2 text-lg font-bold text-white">
            📈 Statistik rata-rata
            @if ($stats['games'] > 0)
                <span class="text-xs font-medium text-slate-500">{{ $stats['games'] }} game · {{ $stats['wins'] }}W {{ $stats['losses'] }}L{{ $groupAverage ? ' · garis putih = rata-rata grup' : '' }}</span>
            @endif
        </h2>

        @if ($stats['games'] === 0)
            <p class="rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-500">
                Belum ada match{{ $queue ? ' '.$queue->label() : '' }} yang tersimpan. Jalankan <code class="text-sky-300">php artisan riot:sync-matches</code>.
            </p>
        @else
            <div class="fx-rise grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ([
                    ['kda', 'KDA', 2, '', '#38bdf8'],
                    ['winrate', 'Winrate', 1, '%', '#fb7185'],
                    ['cs_per_min', 'CS / menit', 2, '', '#4ade80'],
                    ['damage_per_min', 'Damage / menit', 0, '', '#fb923c'],
                    ['gold_per_min', 'Gold / menit', 0, '', '#fbbf24'],
                    ['vision_per_min', 'Vision / menit', 2, '', '#a78bfa'],
                ] as [$key, $label, $decimals, $unit, $color])
                    @php
                        $value = (float) $stats[$key];
                        $average = $groupAverage[$key] ?? null;
                        $scale = $key === 'winrate' ? 100 : max($value, (float) $average, 0.01) * 1.3;
                        $shown = fn (float $number) => \App\Support\Format::number($number, $decimals).$unit;
                    @endphp
                    <div class="fx-lift rounded-2xl border border-slate-800 p-3" style="--fx:{{ $color }};background:linear-gradient(180deg,color-mix(in srgb,{{ $color }} 17%,#0b1224),#0b1224 75%)">
                        <p class="text-[10px] uppercase tracking-wider text-slate-400">{{ $label }}</p>
                        <p class="text-2xl font-bold tabular-nums" style="color:{{ $color }}">{{ $shown($value) }}</p>
                        <div class="relative mt-1.5 h-1.5 rounded-full bg-white/10" aria-hidden="true">
                            <div class="h-full rounded-full" style="width:{{ round(min($value / $scale * 100, 100), 1) }}%;background:{{ $color }}"></div>
                            @if ($average !== null)
                                <span class="absolute -inset-y-1 w-0.5 bg-white" style="left:{{ round(min($average / $scale * 100, 100), 1) }}%"></span>
                            @endif
                        </div>
                        @if ($average !== null)
                            @php $gap = round($value, $decimals) <=> round($average, $decimals); @endphp
                            <p class="mt-1.5 text-[11px] text-slate-400">{{ $gap > 0 ? 'di atas grup' : ($gap < 0 ? 'di bawah grup' : 'setara grup') }} ({{ $shown($average) }})</p>
                        @endif
                        @if ($key === 'kda')
                            <p class="mt-0.5 text-[11px] tabular-nums text-slate-500">{{ \App\Support\Format::number($stats['avg_kills']) }} / {{ \App\Support\Format::number($stats['avg_deaths']) }} / {{ \App\Support\Format::number($stats['avg_assists']) }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-slate-500">Match remake (di bawah 5 menit) tidak dihitung.</p>
        @endif
    </section>

    {{-- The three most played champions, as pictures --}}
    @if (count($topChampions) > 0)
        <section class="mt-6" aria-labelledby="champions-heading">
            <h2 id="champions-heading" class="mb-3 text-lg font-bold text-white">⭐ Champion teratas</h2>
            <ul class="fx-rise grid gap-3 sm:grid-cols-3">
                @foreach (array_slice($topChampions, 0, 3) as $champion)
                    @php
                        $color = $champion['winrate'] >= 50 ? '#34d399' : '#fb7185';
                        // match-v5 says "MonkeyKing"; the big cards use the name players know.
                        $displayName = $ddragon->championNames()[$champion['champion_id']] ?? $champion['champion_name'];
                    @endphp
                    <li>
                        <a href="{{ route('builds.show', ['championId' => $champion['champion_id'], 'player' => $player->id]) }}" style="--fx:{{ $color }}"
                           class="fx-lift flex h-28 flex-col justify-end rounded-2xl border border-slate-800 bg-slate-900 p-3 sm:h-36">
                            <img src="{{ $ddragon->championSplash($champion['champion_name'], $champion['champion_id']) }}" alt="" loading="lazy" class="fx-zoom absolute inset-0 size-full object-cover object-[center_18%]">
                            <span class="absolute inset-0 bg-gradient-to-b from-transparent from-30% to-slate-950/95 to-85%" aria-hidden="true"></span>
                            <span class="relative">
                                <span class="block truncate text-lg font-bold text-white">{{ $displayName }}</span>
                                <span class="block text-xs tabular-nums text-slate-300">
                                    {{ $champion['games'] }} game · <span style="color:{{ $color }}">{{ \App\Support\Format::number($champion['winrate']) }}% menang</span> · {{ \App\Support\Format::number($champion['kda'], 2) }} KDA
                                </span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Wide screens: lanes, trend and friends sit in a column on the right. Narrower: goal and LP, then those, then matches. --}}
    <div class="grid items-start gap-x-6 xl:grid-cols-[minmax(0,1fr)_22rem] xl:grid-rows-[auto_1fr]">
    <div class="min-w-0 xl:col-start-1 xl:row-start-1">
    {{-- Rank goal set by the admin --}}
    @if ($goal)
        <section class="mt-6 rounded-xl border border-indigo-500/30 bg-indigo-500/5 p-4" aria-labelledby="goal-heading">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="goal-heading" class="text-lg font-semibold text-white">Target: {{ $goal['label'] }}</h2>
                <span class="text-sm text-slate-400">Sekarang {{ $goal['current'] }}</span>
            </div>

            <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-800" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $goal['percent'] }}" aria-label="Progres menuju {{ $goal['label'] }}">
                <div @class(['h-full rounded-full', 'bg-emerald-400' => $goal['reached'], 'bg-indigo-400' => ! $goal['reached']]) style="width: {{ $goal['percent'] }}%"></div>
            </div>

            <p class="mt-2 text-sm text-slate-300">
                @if ($goal['reached'])
                    <span class="font-semibold text-emerald-300">Target tercapai! 🎉</span>
                @else
                    <span class="font-semibold text-white">{{ $goal['percent'] }}%</span> menuju target, kurang
                    <span class="font-semibold text-white">{{ $goal['remaining'] }} LP</span>.
                    @if ($goal['eta_days'] !== null)
                        Dengan laju {{ $goal['per_day'] }} LP per hari, perkiraan tercapai dalam
                        <span class="font-semibold text-white">{{ $goal['eta_days'] }} hari</span>.
                    @else
                        <span class="text-slate-500">Belum ada kemajuan dalam {{ \App\Services\Stats\RankGoal::PACE_DAYS }} hari terakhir, jadi belum ada perkiraan.</span>
                    @endif
                @endif
            </p>
        </section>
    @endif

    {{-- LP over time (only Solo/Duo and Flex have LP) --}}
    <section class="mt-6" aria-labelledby="lp-heading">
        <h2 id="lp-heading" class="mb-3 text-lg font-semibold text-white">LP dari waktu ke waktu</h2>
        <div class="rounded-xl border border-slate-800 bg-slate-900/50 p-4">
            @if ($lpChart === null)
                <p class="py-8 text-center text-sm text-slate-500">
                    Grafik LP hanya ada untuk Solo/Duo dan Flex. Pilih salah satunya di atas untuk melihatnya.
                </p>
            @elseif (count($lpChart['datasets'][0]['points']) > 0)
                <div x-data="lpChart(@js($lpChart))" class="relative h-64 sm:h-80">
                    <canvas x-ref="canvas" role="img" aria-label="Grafik LP {{ $player->name }}"></canvas>
                </div>
            @else
                <p class="py-10 text-center text-sm text-slate-500">
                    Belum ada snapshot LP untuk {{ $rankQueue->label() }}. Jalankan <code class="text-sky-300">php artisan riot:sync-ranks</code>.
                </p>
            @endif
        </div>
    </section>

    </div>

    <aside class="min-w-0 xl:col-start-2 xl:row-span-2 xl:row-start-1">
    {{-- Trend: the last games against the ones before them --}}
    @if ($trend)
        <section class="mt-6" aria-labelledby="trend-heading">
            <h2 id="trend-heading" class="text-lg font-semibold text-white">Tren performa</h2>
            <p class="mb-3 text-sm text-slate-400">
                {{ $trend['recent_games'] }} game terakhir dibanding {{ $trend['before_games'] }} game sebelumnya ({{ $queueLabel }}).
            </p>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-2">
                @foreach ($trend['metrics'] as $metric)
                    @php
                        $change = $metric['change'];
                    @endphp
                    <div class="rounded-xl border border-slate-800 bg-slate-900/50 p-4">
                        <p class="text-xs uppercase tracking-wide text-slate-500">{{ $metric['label'] }}</p>
                        <p class="mt-1 text-2xl font-semibold tabular-nums text-white">{{ \App\Support\Format::number($metric['recent'], $metric['decimals']) }}</p>
                        <p class="mt-1 text-xs tabular-nums text-slate-500">
                            @if ($change === null || $change === 0)
                                <span>sama seperti sebelumnya</span>
                            @else
                                <span @class(['font-semibold', 'text-emerald-400' => $change > 0, 'text-rose-400' => $change < 0])>{{ $change > 0 ? '▲ +' : '▼ ' }}{{ $change }}%</span>
                                dari {{ \App\Support\Format::number($metric['before'], $metric['decimals']) }}
                            @endif
                        </p>
                    </div>
                @endforeach

                @php
                    $winrate = $trend['winrate'];
                @endphp
                <div class="rounded-xl border border-slate-800 bg-slate-900/50 p-4">
                    <p class="text-xs uppercase tracking-wide text-slate-500">Winrate</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-white">{{ $winrate['recent'] }}%</p>
                    <p class="mt-1 text-xs tabular-nums text-slate-500">
                        @if ($winrate['change'] === 0)
                            <span>sama seperti sebelumnya</span>
                        @else
                            <span @class(['font-semibold', 'text-emerald-400' => $winrate['change'] > 0, 'text-rose-400' => $winrate['change'] < 0])>{{ $winrate['change'] > 0 ? '▲ +' : '▼ ' }}{{ $winrate['change'] }} poin</span>
                            dari {{ $winrate['before'] }}%
                        @endif
                    </p>
                </div>
            </div>
        </section>
    @endif

    {{-- Further champions (left) and lanes (right) side by side; stacked on a phone --}}
    <div class="mt-6 grid items-start gap-6 lg:grid-cols-2 xl:grid-cols-1">
    @if (count($topChampions) > 3)
        <section aria-labelledby="more-champions-heading">
            <h2 id="more-champions-heading" class="mb-3 text-lg font-semibold text-white">Champion lainnya</h2>
            <ul class="divide-y divide-slate-800/70 overflow-hidden rounded-xl border border-slate-800 bg-slate-900/50">
                @foreach (array_slice($topChampions, 3) as $champion)
                    <li class="flex items-center gap-3 px-4 py-3">
                        <x-champion-icon :name="$champion['champion_name']" :id="$champion['champion_id']" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium text-white">{{ $champion['champion_name'] }}</p>
                            <p class="text-xs tabular-nums text-slate-400">{{ $champion['games'] }} game · {{ $champion['wins'] }}W {{ $champion['games'] - $champion['wins'] }}L</p>
                        </div>
                        <div class="text-right text-sm tabular-nums">
                            <p class="text-slate-200">{{ \App\Support\Format::number($champion['winrate']) }}%</p>
                            <p class="text-xs text-slate-500">{{ \App\Support\Format::number($champion['kda'], 2) }} KDA</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Lanes --}}
    @if (count($roles) > 0)
        <section aria-labelledby="roles-heading">
            <h2 id="roles-heading" class="mb-3 text-lg font-semibold text-white">Lane</h2>
            <ul class="divide-y divide-slate-800/70 overflow-hidden rounded-xl border border-slate-800 bg-slate-900/50">
                @foreach ($roles as $role)
                    <li class="px-4 py-3">
                        <div class="flex items-baseline justify-between gap-3 text-sm">
                            <span class="font-medium text-white">{{ $role['label'] }}</span>
                            <span class="text-xs tabular-nums text-slate-400">{{ $role['games'] }} game ({{ $role['share'] }}%) · {{ \App\Support\Format::number($role['kda'], 2) }} KDA</span>
                            <span @class([
                                'w-12 text-right font-semibold tabular-nums',
                                'text-emerald-400' => $role['winrate'] >= 50,
                                'text-rose-400' => $role['winrate'] < 50,
                            ])>{{ $role['winrate'] }}%</span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-800" aria-hidden="true">
                            <div class="h-full rounded-full bg-indigo-400" style="width: {{ $role['share'] }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
    </div>

    {{-- Lane opponents; ARAM has no lanes, so there is nothing to show for it --}}
    @if ($rivals !== null)
        @include('partials.rivals')
    @endif

    {{-- Records against / with the other tracked players --}}
    @if (count($partners) > 0)
        <section class="mt-6" aria-labelledby="partners-heading">
            <h2 id="partners-heading" class="mb-1 text-lg font-semibold text-white">Main bareng teman</h2>
            <p class="mb-3 text-xs text-slate-500">Rekor {{ $player->name }} saat satu tim dan saat berhadapan.</p>

            <div class="overflow-hidden rounded-xl border border-slate-800 bg-slate-900/50">
                <div class="hidden grid-cols-3 gap-4 border-b border-slate-800 px-4 py-2.5 text-xs uppercase tracking-wide text-slate-500 sm:grid xl:hidden">
                    <span>Teman</span>
                    <span>Satu tim</span>
                    <span>Lawan</span>
                </div>

                <ul class="divide-y divide-slate-800/70">
                    @foreach ($partners as $partner)
                        @php
                            $friend = $partnerPlayers[$partner['player_id']];
                        @endphp
                        <li class="grid gap-2 px-4 py-3 sm:grid-cols-3 sm:items-center sm:gap-4 xl:grid-cols-1 xl:gap-2">
                            <a href="{{ route('players.show', ['player' => $friend, 'queue' => $queueParam]) }}" class="flex items-center gap-3 font-medium text-white hover:text-sky-300">
                                <x-profile-icon :player="$friend" size="size-8" />
                                {{ $friend->name }}
                            </a>

                            <div>
                                <p class="text-xs uppercase tracking-wide text-slate-500 sm:hidden xl:block">Satu tim</p>
                                <x-pair-record :record="$partner['together']" />
                            </div>

                            <div>
                                <p class="text-xs uppercase tracking-wide text-slate-500 sm:hidden xl:block">Lawan</p>
                                <x-pair-record :record="$partner['versus']" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    </aside>

    <div class="min-w-0 xl:col-start-1">
    {{-- Where the player stands and dies; Summoner's Rift only --}}
    @unless (in_array($queue, [\App\Enums\MatchQueue::Aram, \App\Enums\MatchQueue::AramMayhem], true))
        @include('partials.heatmap')
    @endunless

    {{-- Recent matches, drawn like the match history (without the avatar: it is this player's page) --}}
    <section class="mt-6" aria-labelledby="matches-heading">
        <div class="mb-3 flex items-baseline justify-between gap-3">
            <h2 id="matches-heading" class="text-lg font-semibold text-white">Match terakhir</h2>
            <a href="{{ route('matches.index', array_filter(['player' => $player->id, 'mode' => $queue?->slug()])) }}" class="text-sm text-sky-400 hover:text-sky-300">Semua match &rarr;</a>
        </div>

        @forelse ($recentGames->groupBy(fn (array $g) => $g['started_at']->format('Y-m-d')) as $day => $games)
            @php
                $counted = $games->where('is_remake', false);
                $wins = $counted->where('win', true)->count();
            @endphp
            <div class="mb-5">
                <div class="mb-2 flex items-baseline justify-between">
                    <h3 class="text-sm font-semibold text-slate-300">{{ \Illuminate\Support\Carbon::parse($day)->translatedFormat('j F Y') }}</h3>
                    <span class="text-xs text-slate-500">{{ $wins }}W {{ $counted->count() - $wins }}L</span>
                </div>

                <div class="space-y-2">
                    @foreach ($games as $game)
                        <div class="flex items-stretch gap-2">
                            <div class="min-w-0 flex-1">
                                <x-game-row :game="$game" :avatar="false" :box="$game['win'] ? 'border-sky-500/25 bg-sky-500/5' : 'border-rose-500/25 bg-rose-500/5'" />
                            </div>
                            {{-- Opens the match with the radar pop-up on this player's lane --}}
                            @if ($game['position'] && ! $game['is_remake'])
                                <a href="{{ route('matches.show', ['gameMatch' => $game['match_id'], 'vs' => $game['position']]) }}"
                                   title="Compare dengan lawan lane"
                                   aria-label="Compare lane {{ $game['champion_name'] }} di match ini"
                                   class="flex w-8 shrink-0 items-center justify-center rounded-xl border border-slate-800 text-slate-400 transition hover:border-sky-500 hover:text-sky-300">
                                    <svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M10 2l7 4v8l-7 4-7-4V6z" /><path d="M10 6l3.5 2v4L10 14l-3.5-2V8z" /></svg>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-500">Belum ada match.</p>
        @endforelse
    </section>
    </div>
    </div>

    <div class="mt-8 text-center">
        <a href="{{ route('compare', ['players' => $player->id, 'queue' => $queueParam]) }}"
           class="inline-block rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-300 hover:border-sky-500 hover:text-sky-300">
            Bandingkan dengan pemain lain
        </a>
    </div>

    {{-- Pop-ups opened from the buttons in the header --}}
    <x-player-panel name="coach" :title="'📣 Saran Pelatih untuk '.$player->name" wide
                    :subtitle="$coach['games'].' game terakhir ('.$queueLabel.'), dibandingkan dengan lawan satu lane'">
        @include('partials.coach')
    </x-player-panel>

    <x-player-panel name="champlevel" title="🎯 Champion vs level sendiri" wide
                    subtitle="Winrate di tiap champion dibanding winrate di champion lainnya milik pemain yang sama.">
        @include('partials.champion-level')
    </x-player-panel>

    <x-player-panel name="mastery" title="⭐ Champion mastery" wide
                    :subtitle="$masteries->isEmpty() ? 'Level dan poin mastery dari Riot, diperbarui tiap hari.' : number_format($masteries->sum('points'), 0, ',', '.').' poin dari '.$masteries->count().' champion teratas'">
        @if ($masteries->isEmpty())
            <p class="rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">
                Belum ada data mastery. Data ini diambil dari Riot saat sinkron berikutnya.
            </p>
        @else
            @php
                $topPoints = max((int) $masteries->first()->points, 1);
                // Level badge and bar colour (class names are written out so Tailwind keeps them).
                $levelStyle = fn (int $level) => match (true) {
                    $level >= 10 => ['bg-rose-500 text-white', 'bg-rose-500'],
                    $level >= 7 => ['bg-violet-500 text-white', 'bg-violet-500'],
                    $level >= 5 => ['bg-sky-500 text-slate-950', 'bg-sky-500'],
                    default => ['bg-slate-500 text-white', 'bg-slate-500'],
                };
            @endphp
            <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($masteries as $mastery)
                    @php
                        [$badge, $bar] = $levelStyle((int) $mastery->level);
                        $isTop = $loop->first;
                        $championName = $championNames[$mastery->champion_id] ?? 'Champion #'.$mastery->champion_id;
                    @endphp
                    <li @class([
                        'rounded-xl border p-3',
                        'border-amber-500/50 bg-amber-500/5 sm:col-span-2 lg:col-span-3' => $isTop,
                        'border-slate-800 bg-slate-950/40' => ! $isTop,
                    ])>
                        <div class="flex items-center gap-3">
                            <div class="relative shrink-0">
                                <x-champion-icon :name="$championName" :id="$mastery->champion_id" :size="$isTop ? 'size-16 sm:size-20' : 'size-14'" />
                                <span class="absolute -bottom-1.5 -right-1.5 grid min-w-6 place-items-center rounded-full border-2 border-slate-900 px-1 text-xs font-black tabular-nums {{ $badge }}" title="Mastery level {{ $mastery->level }}">{{ $mastery->level }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                @if ($isTop)
                                    <p class="text-[11px] font-extrabold uppercase tracking-wide text-amber-300">Champion utama</p>
                                @endif
                                <p @class(['truncate font-bold text-white', 'text-lg' => $isTop])>{{ $championName }}</p>
                                <p class="text-sm font-semibold tabular-nums text-amber-300">{{ number_format($mastery->points, 0, ',', '.') }} <span class="text-xs font-normal text-slate-400">poin</span></p>
                            </div>
                        </div>
                        <div class="mt-2.5 h-1.5 overflow-hidden rounded-full bg-slate-800" role="img" aria-label="{{ round($mastery->points / $topPoints * 100) }}% dari champion utama">
                            <div class="h-full rounded-full {{ $bar }}" style="width: {{ max(round($mastery->points / $topPoints * 100), 3) }}%"></div>
                        </div>
                        <p class="mt-1.5 text-[11px] text-slate-500">
                            {{ $mastery->last_played_at ? 'Terakhir dimainkan '.$mastery->last_played_at->diffForHumans() : 'Belum ada data waktu main' }}
                        </p>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-player-panel>

    <x-player-panel name="finder" title="🔎 Cari Champion" wide
                    :subtitle="$finder['ready'] ? 'Dibaca dari '.$finder['games'].' game ('.$queueLabel.') dan gaya mainmu.' : 'Rekomendasi champion dari gaya mainmu.'">
        @include('partials.champion-finder')
    </x-player-panel>

    <x-player-panel name="achievements" title="Achievement"
                    :subtitle="collect($achievements)->whereNotNull('earned_at')->count().' dari '.count($achievements).' pencapaian diraih. Yang sudah diraih tampil di atas.'">
        <ul class="grid gap-3 sm:grid-cols-2">
            @foreach ($achievements as $achievement)
                <li @class([
                    'flex items-center gap-3 rounded-xl border p-3',
                    'border-amber-500/30 bg-amber-500/5' => $achievement['earned_at'],
                    'border-slate-800 bg-slate-900/30 opacity-50' => ! $achievement['earned_at'],
                ])>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-slate-800 text-xl {{ $achievement['earned_at'] ? '' : 'grayscale' }}" aria-hidden="true">{{ $achievement['icon'] }}</span>
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-white">{{ $achievement['name'] }}</p>
                        <p class="text-xs text-slate-400">{{ $achievement['description'] }}</p>
                        <p class="text-xs text-slate-500">
                            {{ $achievement['earned_at'] ? 'Diraih '.$achievement['earned_at']->translatedFormat('j M Y') : 'Belum diraih' }}
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>
    </x-player-panel>
  </div>
@endsection
